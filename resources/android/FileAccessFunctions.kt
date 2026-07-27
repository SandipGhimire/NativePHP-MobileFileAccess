package com.sandip.plugins.file_access

import android.net.Uri
import android.provider.OpenableColumns
import android.util.Base64
import androidx.activity.result.contract.ActivityResultContracts
import androidx.fragment.app.Fragment
import androidx.fragment.app.FragmentActivity
import com.nativephp.mobile.bridge.BridgeFunction
import com.nativephp.mobile.bridge.BridgeResponse
import com.nativephp.mobile.utils.NativeActionCoordinator
import org.json.JSONObject
import java.io.IOException

object FileAccessFunctions {

    const val SAVED_EVENT = "Sandip\\FileAccess\\Native\\Events\\FileAccess\\FileSaved"
    const val SAVE_CANCELLED_EVENT = "Sandip\\FileAccess\\Native\\Events\\FileAccess\\SaveCancelled"
    const val PICKED_EVENT = "Sandip\\FileAccess\\Native\\Events\\FileAccess\\FilePicked"
    const val PICK_CANCELLED_EVENT = "Sandip\\FileAccess\\Native\\Events\\FileAccess\\PickCancelled"

    class Save(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val fileName = (parameters["fileName"] as? String)?.trim()
            val contentBase64 = parameters["contentBase64"] as? String
            val id = parameters["id"] as? String

            if (fileName.isNullOrEmpty()) {
                return BridgeResponse.error("FILE_NAME_REQUIRED", "A non-empty fileName is required.")
            }

            if (contentBase64 == null) {
                return BridgeResponse.error("CONTENT_REQUIRED", "contentBase64 is required.")
            }

            val bytes = try {
                Base64.decode(contentBase64, Base64.NO_WRAP)
            } catch (e: IllegalArgumentException) {
                return BridgeResponse.error("INVALID_CONTENT", "contentBase64 is not valid base64.")
            }

            activity.runOnUiThread {
                FileAccessCoordinator.install(activity).launchSave(fileName, bytes, id)
            }

            return BridgeResponse.success(mapOf("started" to true))
        }
    }

    class Pick(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val id = parameters["id"] as? String

            @Suppress("UNCHECKED_CAST")
            val mimeTypes = (parameters["mimeTypes"] as? List<String>)
                ?.filter { it.isNotBlank() }
                ?.takeIf { it.isNotEmpty() }
                ?: listOf("*/*")

            activity.runOnUiThread {
                FileAccessCoordinator.install(activity).launchPick(mimeTypes.toTypedArray(), id)
            }

            return BridgeResponse.success(mapOf("started" to true))
        }
    }
}

class FileAccessCoordinator : Fragment() {

    private var pendingSaveId: String? = null
    private var pendingSaveBytes: ByteArray? = null
    private var pendingSaveFileName: String? = null
    private var pendingPickId: String? = null

    private val createDocumentLauncher =
        registerForActivityResult(ActivityResultContracts.CreateDocument("*/*")) { uri ->
            handleSaveResult(uri)
        }

    private val openDocumentLauncher =
        registerForActivityResult(ActivityResultContracts.OpenDocument()) { uri ->
            handlePickResult(uri)
        }

    fun launchSave(fileName: String, bytes: ByteArray, id: String?) {
        pendingSaveId = id
        pendingSaveBytes = bytes
        pendingSaveFileName = fileName
        createDocumentLauncher.launch(fileName)
    }

    fun launchPick(mimeTypes: Array<String>, id: String?) {
        pendingPickId = id
        openDocumentLauncher.launch(mimeTypes)
    }

    private fun handleSaveResult(uri: Uri?) {
        val id = pendingSaveId
        val bytes = pendingSaveBytes
        val fileName = pendingSaveFileName
        pendingSaveId = null
        pendingSaveBytes = null
        pendingSaveFileName = null

        val activity = activity ?: return

        if (uri == null || bytes == null || fileName == null) {
            dispatchCancelled(activity, FileAccessFunctions.SAVE_CANCELLED_EVENT, id, "user_cancelled")
            return
        }

        try {
            val stream = activity.contentResolver.openOutputStream(uri, "wt")
                ?: throw IOException("Unable to open output stream for $uri")

            stream.use { it.write(bytes) }

            val payload = JSONObject().apply {
                put("fileName", fileName)
                put("size", bytes.size)
                if (id != null) put("id", id)
            }
            NativeActionCoordinator.dispatchEvent(activity, FileAccessFunctions.SAVED_EVENT, payload.toString())
        } catch (e: Exception) {
            dispatchFailure(activity, FileAccessFunctions.SAVE_CANCELLED_EVENT, id, "write_failed", e)
        }
    }

    private fun handlePickResult(uri: Uri?) {
        val id = pendingPickId
        pendingPickId = null

        val activity = activity ?: return

        if (uri == null) {
            dispatchCancelled(activity, FileAccessFunctions.PICK_CANCELLED_EVENT, id, "user_cancelled")
            return
        }

        try {
            val bytes = activity.contentResolver.openInputStream(uri)?.use { it.readBytes() }
                ?: throw IOException("Unable to open input stream for $uri")

            val fileName = queryDisplayName(activity, uri) ?: uri.lastPathSegment ?: "file"
            val mimeType = activity.contentResolver.getType(uri) ?: "application/octet-stream"

            val payload = JSONObject().apply {
                put("fileName", fileName)
                put("mimeType", mimeType)
                put("size", bytes.size)
                put("contentBase64", Base64.encodeToString(bytes, Base64.NO_WRAP))
                if (id != null) put("id", id)
            }
            NativeActionCoordinator.dispatchEvent(activity, FileAccessFunctions.PICKED_EVENT, payload.toString())
        } catch (e: Exception) {
            dispatchFailure(activity, FileAccessFunctions.PICK_CANCELLED_EVENT, id, "read_failed", e)
        }
    }

    private fun dispatchCancelled(activity: FragmentActivity, event: String, id: String?, reason: String) {
        val payload = JSONObject().apply {
            put("reason", reason)
            if (id != null) put("id", id)
        }
        NativeActionCoordinator.dispatchEvent(activity, event, payload.toString())
    }

    private fun dispatchFailure(activity: FragmentActivity, event: String, id: String?, reason: String, e: Exception) {
        val payload = JSONObject().apply {
            put("reason", reason)
            put("message", e.message ?: reason)
            if (id != null) put("id", id)
        }
        NativeActionCoordinator.dispatchEvent(activity, event, payload.toString())
    }

    private fun queryDisplayName(activity: FragmentActivity, uri: Uri): String? {
        return try {
            activity.contentResolver.query(uri, arrayOf(OpenableColumns.DISPLAY_NAME), null, null, null)?.use { cursor ->
                if (!cursor.moveToFirst()) return null
                val index = cursor.getColumnIndex(OpenableColumns.DISPLAY_NAME)
                if (index >= 0) cursor.getString(index) else null
            }
        } catch (e: Exception) {
            null
        }
    }

    companion object {
        private const val TAG = "FileAccessCoordinator"

        fun install(activity: FragmentActivity): FileAccessCoordinator =
            activity.supportFragmentManager.findFragmentByTag(TAG) as? FileAccessCoordinator
                ?: FileAccessCoordinator().also {
                    activity.supportFragmentManager.beginTransaction()
                        .add(it, TAG)
                        .commitNow()
                }
    }
}

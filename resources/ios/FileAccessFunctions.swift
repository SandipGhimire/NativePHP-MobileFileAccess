import UIKit
import UniformTypeIdentifiers

enum FileAccessFunctions {

    static let savedEvent = "Sandip\\FileAccess\\Native\\Events\\FileAccess\\FileSaved"
    static let saveCancelledEvent = "Sandip\\FileAccess\\Native\\Events\\FileAccess\\SaveCancelled"
    static let pickedEvent = "Sandip\\FileAccess\\Native\\Events\\FileAccess\\FilePicked"
    static let pickCancelledEvent = "Sandip\\FileAccess\\Native\\Events\\FileAccess\\PickCancelled"

    static var activeCoordinator: FileAccessCoordinator?

    class Save: BridgeFunction {
        func execute(parameters: [String: Any]) throws -> [String: Any] {
            guard let fileName = (parameters["fileName"] as? String)?.trimmingCharacters(in: .whitespacesAndNewlines),
                  !fileName.isEmpty else {
                return BridgeResponse.error(code: "FILE_NAME_REQUIRED", message: "A non-empty fileName is required.")
            }

            guard let contentBase64 = parameters["contentBase64"] as? String else {
                return BridgeResponse.error(code: "CONTENT_REQUIRED", message: "contentBase64 is required.")
            }

            guard let data = Data(base64Encoded: contentBase64) else {
                return BridgeResponse.error(code: "INVALID_CONTENT", message: "contentBase64 is not valid base64.")
            }

            let id = parameters["id"] as? String

            DispatchQueue.main.async {
                FileAccessFunctions.presentSave(fileName: fileName, data: data, id: id)
            }

            return BridgeResponse.success(data: ["started": true])
        }
    }

    class Pick: BridgeFunction {
        func execute(parameters: [String: Any]) throws -> [String: Any] {
            let id = parameters["id"] as? String

            DispatchQueue.main.async {
                FileAccessFunctions.presentPick(id: id)
            }

            return BridgeResponse.success(data: ["started": true])
        }
    }

    private static func rootViewController() -> UIViewController? {
        UIApplication.shared.connectedScenes
            .compactMap { $0 as? UIWindowScene }
            .flatMap { $0.windows }
            .first(where: { $0.isKeyWindow })?.rootViewController
    }

    private static func presentSave(fileName: String, data: Data, id: String?) {
        guard let presenter = rootViewController() else {
            LaravelBridge.shared.send?(saveCancelledEvent, ["reason": "no_root_view_controller", "id": id])
            return
        }

        let tempURL = FileManager.default.temporaryDirectory.appendingPathComponent(fileName)

        do {
            try data.write(to: tempURL, options: .atomic)
        } catch {
            LaravelBridge.shared.send?(saveCancelledEvent, [
                "reason": "write_failed",
                "message": error.localizedDescription,
                "id": id,
            ])
            return
        }

        let picker = UIDocumentPickerViewController(forExporting: [tempURL], asCopy: true)
        let coordinator = FileAccessCoordinator(mode: .save(fileName: fileName, size: data.count, tempURL: tempURL), id: id)
        picker.delegate = coordinator
        activeCoordinator = coordinator

        presenter.present(picker, animated: true)
    }

    private static func presentPick(id: String?) {
        guard let presenter = rootViewController() else {
            LaravelBridge.shared.send?(pickCancelledEvent, ["reason": "no_root_view_controller", "id": id])
            return
        }

        let picker = UIDocumentPickerViewController(forOpeningContentTypes: [UTType.data], asCopy: true)
        let coordinator = FileAccessCoordinator(mode: .pick, id: id)
        picker.delegate = coordinator
        activeCoordinator = coordinator

        presenter.present(picker, animated: true)
    }
}

enum FileAccessMode {
    case save(fileName: String, size: Int, tempURL: URL)
    case pick
}

final class FileAccessCoordinator: NSObject, UIDocumentPickerDelegate {
    private let mode: FileAccessMode
    private let id: String?

    fileprivate init(mode: FileAccessMode, id: String?) {
        self.mode = mode
        self.id = id
    }

    func documentPicker(_ controller: UIDocumentPickerViewController, didPickDocumentsAt urls: [URL]) {
        defer { FileAccessFunctions.activeCoordinator = nil }

        guard let url = urls.first else {
            finishCancelled(reason: "user_cancelled")
            return
        }

        switch mode {
        case .save(let fileName, let size, let tempURL):
            try? FileManager.default.removeItem(at: tempURL)

            LaravelBridge.shared.send?(FileAccessFunctions.savedEvent, [
                "fileName": fileName,
                "size": size,
                "id": id,
            ])

        case .pick:
            let didStartAccessing = url.startAccessingSecurityScopedResource()
            defer { if didStartAccessing { url.stopAccessingSecurityScopedResource() } }

            do {
                let data = try Data(contentsOf: url)
                let mimeType = UTType(filenameExtension: url.pathExtension)?.preferredMIMEType ?? "application/octet-stream"

                LaravelBridge.shared.send?(FileAccessFunctions.pickedEvent, [
                    "fileName": url.lastPathComponent,
                    "mimeType": mimeType,
                    "size": data.count,
                    "contentBase64": data.base64EncodedString(),
                    "id": id,
                ])
            } catch {
                LaravelBridge.shared.send?(FileAccessFunctions.pickCancelledEvent, [
                    "reason": "read_failed",
                    "message": error.localizedDescription,
                    "id": id,
                ])
            }
        }
    }

    func documentPickerWasCancelled(_ controller: UIDocumentPickerViewController) {
        FileAccessFunctions.activeCoordinator = nil

        if case .save(_, _, let tempURL) = mode {
            try? FileManager.default.removeItem(at: tempURL)
        }

        finishCancelled(reason: "user_cancelled")
    }

    private func finishCancelled(reason: String) {
        switch mode {
        case .save:
            LaravelBridge.shared.send?(FileAccessFunctions.saveCancelledEvent, ["reason": reason, "id": id])
        case .pick:
            LaravelBridge.shared.send?(FileAccessFunctions.pickCancelledEvent, ["reason": reason, "id": id])
        }
    }
}

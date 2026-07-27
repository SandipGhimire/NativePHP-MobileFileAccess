const baseUrl = "/_native/api/call";

async function bridgeCall(method, params = {}) {
  const response = await fetch(baseUrl, {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
      "X-CSRF-TOKEN":
        document.querySelector('meta[name="csrf-token"]')?.content || "",
    },
    body: JSON.stringify({ method, params }),
  });

  const result = await response.json();

  if (result.status === "error") {
    const error = new Error(
      result.message || "The native file picker could not be started.",
    );
    error.code = result.code;
    throw error;
  }

  return result.data;
}

function toBase64(input) {
  if (typeof input === "string") {
    return input;
  }

  const bytes = input instanceof ArrayBuffer ? new Uint8Array(input) : input;
  const chunkSize = 0x8000;
  let binary = "";

  for (let i = 0; i < bytes.length; i += chunkSize) {
    binary += String.fromCharCode.apply(
      null,
      bytes.subarray(i, i + chunkSize),
    );
  }

  return btoa(binary);
}

function fromBase64(base64) {
  const binary = atob(base64);
  const bytes = new Uint8Array(binary.length);

  for (let i = 0; i < binary.length; i++) {
    bytes[i] = binary.charCodeAt(i);
  }

  return bytes;
}

class PendingFileSave {
  constructor(fileName, content) {
    if (!fileName) {
      throw new Error("A file name is required.");
    }

    this._fileName = fileName;
    this._contentBase64 = toBase64(content);
    this._mimeType = "application/octet-stream";
    this._id = null;
    this._started = false;
  }

  mimeType(mimeType) {
    this._mimeType = mimeType;
    return this;
  }

  id(id) {
    this._id = id;
    return this;
  }

  getId() {
    return this._id;
  }

  then(resolve, reject) {
    if (this._started) {
      return resolve();
    }
    this._started = true;

    return bridgeCall("FileAccess.Save", {
      fileName: this._fileName,
      mimeType: this._mimeType,
      contentBase64: this._contentBase64,
      id: this._id,
    }).then(resolve, reject);
  }
}

class PendingFilePick {
  constructor() {
    this._mimeTypes = ["*/*"];
    this._id = null;
    this._started = false;
  }

  mimeTypes(mimeTypes) {
    if (!Array.isArray(mimeTypes) || mimeTypes.length === 0) {
      throw new Error("At least one MIME type must be specified.");
    }

    this._mimeTypes = [...new Set(mimeTypes)];
    return this;
  }

  id(id) {
    this._id = id;
    return this;
  }

  getId() {
    return this._id;
  }

  then(resolve, reject) {
    if (this._started) {
      return resolve();
    }
    this._started = true;

    return bridgeCall("FileAccess.Pick", {
      mimeTypes: this._mimeTypes,
      id: this._id,
    }).then(resolve, reject);
  }
}

export const FileAccess = {
  save: (fileName, content) => new PendingFileSave(fileName, content),
  pick: () => new PendingFilePick(),
};

export { PendingFileSave, PendingFilePick, toBase64, fromBase64 };

const _eventListeners = {};
let _listenerInstalled = false;

function installListener() {
  if (_listenerInstalled) {
    return;
  }

  document.addEventListener("native-event", (e) => {
    const eventName = e.detail.event.replace(/^(\\)+/, "");
    const payload = e.detail.payload;
    (_eventListeners[eventName] || []).forEach((callback) =>
      callback(payload, eventName),
    );
  });

  _listenerInstalled = true;
}

export function On(eventName, callback) {
  installListener();
  (_eventListeners[eventName] ??= []).push(callback);
}

export function Off(eventName, callback) {
  if (_eventListeners[eventName]) {
    _eventListeners[eventName] = _eventListeners[eventName].filter(
      (cb) => cb !== callback,
    );
  }
}

export const Events = {
  FileAccess: {
    FileSaved: "Sandip\\FileAccess\\Native\\Events\\FileAccess\\FileSaved",
    SaveCancelled:
      "Sandip\\FileAccess\\Native\\Events\\FileAccess\\SaveCancelled",
    FilePicked: "Sandip\\FileAccess\\Native\\Events\\FileAccess\\FilePicked",
    PickCancelled:
      "Sandip\\FileAccess\\Native\\Events\\FileAccess\\PickCancelled",
  },
};

export default {
  FileAccess,
  On,
  Off,
  Events,
  PendingFileSave,
  PendingFilePick,
  toBase64,
  fromBase64,
};

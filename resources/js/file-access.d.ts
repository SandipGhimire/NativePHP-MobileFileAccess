export interface BridgeError extends Error {
  code?: string;
}

export interface SaveStartedResult {
  started: true;
}

export interface PickStartedResult {
  started: true;
}

export interface FileSavedPayload {
  fileName: string;
  size: number;
  id: string | null;
}

export interface SaveCancelledPayload {
  reason: string | null;
  message?: string;
  id: string | null;
}

export interface FilePickedPayload {
  fileName: string;
  mimeType: string;
  size: number;
  contentBase64: string;
  id: string | null;
}

export interface PickCancelledPayload {
  reason: string | null;
  message?: string;
  id: string | null;
}

export type FileContent = string | Uint8Array | ArrayBuffer;

export declare class PendingFileSave implements PromiseLike<SaveStartedResult> {
  constructor(fileName: string, content: FileContent);
  mimeType(mimeType: string): this;
  id(id: string): this;
  getId(): string | null;
  then<TResult1 = SaveStartedResult, TResult2 = never>(
    onfulfilled?: ((value: SaveStartedResult) => TResult1 | PromiseLike<TResult1>) | null,
    onrejected?: ((reason: BridgeError) => TResult2 | PromiseLike<TResult2>) | null,
  ): PromiseLike<TResult1 | TResult2>;
}

export declare class PendingFilePick implements PromiseLike<PickStartedResult> {
  mimeTypes(mimeTypes: string[]): this;
  id(id: string): this;
  getId(): string | null;
  then<TResult1 = PickStartedResult, TResult2 = never>(
    onfulfilled?: ((value: PickStartedResult) => TResult1 | PromiseLike<TResult1>) | null,
    onrejected?: ((reason: BridgeError) => TResult2 | PromiseLike<TResult2>) | null,
  ): PromiseLike<TResult1 | TResult2>;
}

export declare const FileAccess: {
  save(fileName: string, content: FileContent): PendingFileSave;
  pick(): PendingFilePick;
};

export declare function toBase64(input: FileContent): string;
export declare function fromBase64(base64: string): Uint8Array;

export declare function On(
  eventName: string,
  callback: (payload: any, eventName: string) => void,
): void;

export declare function Off(
  eventName: string,
  callback: (payload: any, eventName: string) => void,
): void;

export declare const Events: {
  FileAccess: {
    FileSaved: string;
    SaveCancelled: string;
    FilePicked: string;
    PickCancelled: string;
  };
};

declare const _default: {
  FileAccess: typeof FileAccess;
  On: typeof On;
  Off: typeof Off;
  Events: typeof Events;
  PendingFileSave: typeof PendingFileSave;
  PendingFilePick: typeof PendingFilePick;
  toBase64: typeof toBase64;
  fromBase64: typeof fromBase64;
};

export default _default;

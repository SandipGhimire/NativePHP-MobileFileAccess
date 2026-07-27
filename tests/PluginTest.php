<?php

use Sandip\FileAccess\Native\FileAccess;
use Sandip\FileAccess\Native\PendingFilePick;
use Sandip\FileAccess\Native\PendingFileSave;

beforeEach(function () {
    $this->pluginPath = dirname(__DIR__);
    $this->manifestPath = $this->pluginPath.'/nativephp.json';
});

describe('Plugin Manifest', function () {
    it('has a valid nativephp.json file', function () {
        expect(file_exists($this->manifestPath))->toBeTrue();

        $content = file_get_contents($this->manifestPath);
        json_decode($content, true);

        expect(json_last_error())->toBe(JSON_ERROR_NONE);
    });

    it('has required fields', function () {
        $manifest = json_decode(file_get_contents($this->manifestPath), true);

        expect($manifest)->toHaveKeys(['name', 'namespace', 'bridge_functions']);
        expect($manifest['name'])->toBe('sghimire/mobile-file-access');
        expect($manifest['namespace'])->toBe('FileAccess');
    });

    it('registers its FileAccess.* bridge functions', function () {
        $manifest = json_decode(file_get_contents($this->manifestPath), true);

        $names = array_column($manifest['bridge_functions'], 'name');

        expect($names)->toBe(['FileAccess.Save', 'FileAccess.Pick']);

        foreach ($manifest['bridge_functions'] as $function) {
            expect($function)->toHaveKeys(['name']);
            expect(isset($function['android']) || isset($function['ios']))->toBeTrue();
        }
    });

    it('requires no dangerous permissions on either platform', function () {
        $manifest = json_decode(file_get_contents($this->manifestPath), true);

        expect($manifest['android']['permissions'])->toBe([]);
        expect($manifest['ios']['permissions'])->toBe([]);
    });
});

describe('Native Code', function () {
    it('has Android Kotlin file', function () {
        $kotlinFile = $this->pluginPath.'/resources/android/FileAccessFunctions.kt';

        expect(file_exists($kotlinFile))->toBeTrue();

        $content = file_get_contents($kotlinFile);
        expect($content)->toContain('package com.sandip.plugins.file_access');
        expect($content)->toContain('object FileAccessFunctions');
        expect($content)->toContain('BridgeFunction');
    });

    it('has iOS Swift file', function () {
        $swiftFile = $this->pluginPath.'/resources/ios/FileAccessFunctions.swift';

        expect(file_exists($swiftFile))->toBeTrue();

        $content = file_get_contents($swiftFile);
        expect($content)->toContain('enum FileAccessFunctions');
        expect($content)->toContain('BridgeFunction');
    });

    it('has matching bridge function classes in native code', function () {
        $manifest = json_decode(file_get_contents($this->manifestPath), true);

        $kotlinContent = file_get_contents($this->pluginPath.'/resources/android/FileAccessFunctions.kt');
        $swiftContent = file_get_contents($this->pluginPath.'/resources/ios/FileAccessFunctions.swift');

        foreach ($manifest['bridge_functions'] as $function) {
            if (isset($function['android'])) {
                $parts = explode('.', $function['android']);
                $className = end($parts);
                expect($kotlinContent)->toContain("class {$className}");
            }

            if (isset($function['ios'])) {
                $parts = explode('.', $function['ios']);
                $className = end($parts);
                expect($swiftContent)->toContain("class {$className}");
            }
        }
    });

    it('uses the Storage Access Framework / document picker, not raw storage permissions', function () {
        $kotlinContent = file_get_contents($this->pluginPath.'/resources/android/FileAccessFunctions.kt');
        $swiftContent = file_get_contents($this->pluginPath.'/resources/ios/FileAccessFunctions.swift');

        expect($kotlinContent)->toContain('ActivityResultContracts.CreateDocument');
        expect($kotlinContent)->toContain('ActivityResultContracts.OpenDocument');
        expect($kotlinContent)->not->toContain('WRITE_EXTERNAL_STORAGE');
        expect($kotlinContent)->not->toContain('READ_EXTERNAL_STORAGE');

        expect($swiftContent)->toContain('UIDocumentPickerViewController');
    });

    it('validates required parameters natively before touching the filesystem', function () {
        $kotlinContent = file_get_contents($this->pluginPath.'/resources/android/FileAccessFunctions.kt');
        $swiftContent = file_get_contents($this->pluginPath.'/resources/ios/FileAccessFunctions.swift');

        foreach ([$kotlinContent, $swiftContent] as $content) {
            expect($content)->toContain('FILE_NAME_REQUIRED');
            expect($content)->toContain('CONTENT_REQUIRED');
        }
    });
});

describe('PHP Classes', function () {
    it('has service provider', function () {
        $file = $this->pluginPath.'/src/FileAccessServiceProvider.php';
        expect(file_exists($file))->toBeTrue();

        $content = file_get_contents($file);
        expect($content)->toContain('namespace Sandip\FileAccess\Native');
        expect($content)->toContain('class FileAccessServiceProvider');
    });

    it('has facade', function () {
        $file = $this->pluginPath.'/src/Facades/FileAccess.php';
        expect(file_exists($file))->toBeTrue();

        $content = file_get_contents($file);
        expect($content)->toContain('namespace Sandip\FileAccess\Native\Facades');
        expect($content)->toContain('class FileAccess extends Facade');
    });

    it('has main implementation class', function () {
        expect(file_exists($this->pluginPath.'/src/FileAccess.php'))->toBeTrue();
    });

    it('has all four events', function () {
        expect(file_exists($this->pluginPath.'/src/Events/FileAccess/FileSaved.php'))->toBeTrue();
        expect(file_exists($this->pluginPath.'/src/Events/FileAccess/SaveCancelled.php'))->toBeTrue();
        expect(file_exists($this->pluginPath.'/src/Events/FileAccess/FilePicked.php'))->toBeTrue();
        expect(file_exists($this->pluginPath.'/src/Events/FileAccess/PickCancelled.php'))->toBeTrue();
    });
});

describe('FileAccess manager', function () {
    it('save() returns a PendingFileSave builder', function () {
        expect((new FileAccess)->save('backup.bin', 'content'))->toBeInstanceOf(PendingFileSave::class);
    });

    it('pick() returns a PendingFilePick builder', function () {
        expect((new FileAccess)->pick())->toBeInstanceOf(PendingFilePick::class);
    });

    it('rejects an empty file name', function () {
        new PendingFileSave('', 'content');
    })->throws(InvalidArgumentException::class);

    it('rejects an empty mimeTypes list on pick', function () {
        (new PendingFilePick)->mimeTypes([]);
    })->throws(InvalidArgumentException::class);

    it('returns false from save() outside a native runtime', function () {
        expect((new FileAccess)->save('backup.bin', 'content')->save())->toBeFalse();
    });

    it('returns false from pick() outside a native runtime', function () {
        expect((new FileAccess)->pick()->pick())->toBeFalse();
    });

    it('builder methods are chainable', function () {
        $save = (new FileAccess)->save('backup.bin', 'content')->mimeType('application/octet-stream')->id('export-1');
        expect($save)->toBeInstanceOf(PendingFileSave::class);
        expect($save->getId())->toBe('export-1');

        $pick = (new FileAccess)->pick()->mimeTypes(['*/*'])->id('import-1');
        expect($pick)->toBeInstanceOf(PendingFilePick::class);
        expect($pick->getId())->toBe('import-1');
    });
});

describe('Composer Configuration', function () {
    it('has valid composer.json', function () {
        $composerPath = $this->pluginPath.'/composer.json';
        expect(file_exists($composerPath))->toBeTrue();

        $composer = json_decode(file_get_contents($composerPath), true);

        expect(json_last_error())->toBe(JSON_ERROR_NONE);
        expect($composer['name'])->toBe('sghimire/mobile-file-access');
        expect($composer['type'])->toBe('nativephp-plugin');
        expect($composer['extra']['nativephp']['manifest'])->toBe('nativephp.json');
        expect($composer['autoload']['psr-4'])->toHaveKey('Sandip\\FileAccess\\Native\\');
    });
});

describe('Lifecycle Hooks', function () {
    it('has copy_assets hook command', function () {
        $manifest = json_decode(file_get_contents($this->manifestPath), true);

        expect($manifest['hooks']['copy_assets'] ?? null)->not->toBeNull();

        $commandFile = $this->pluginPath.'/src/Commands/CopyAssetsCommand.php';
        expect(file_exists($commandFile))->toBeTrue();
    });

    it('copy_assets command extends NativePluginHookCommand', function () {
        $content = file_get_contents($this->pluginPath.'/src/Commands/CopyAssetsCommand.php');

        expect($content)->toContain('extends NativePluginHookCommand');
        expect($content)->toContain('use Native\Mobile\Plugins\Commands\NativePluginHookCommand');
    });

    it('copy_assets command has correct signature', function () {
        $manifest = json_decode(file_get_contents($this->manifestPath), true);
        $expectedSignature = $manifest['hooks']['copy_assets'];

        $content = file_get_contents($this->pluginPath.'/src/Commands/CopyAssetsCommand.php');

        expect($content)->toContain('$signature = \''.$expectedSignature.'\'');
    });
});

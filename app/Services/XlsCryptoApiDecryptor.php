<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Descriptografa arquivos XLS BIFF8 protegidos por RC4 CryptoAPI.
 *
 * Implementação direcionada ao formato OLE/BIFF8 e ao perfil RC4 CryptoAPI
 * identificado no arquivo de referência. Não suporta XLSX, AES, XOR ou
 * todos os perfis históricos de XLS.
 *
 * Requer PHP 8.1+ com iconv.
 */
final class XlsCryptoApiDecryptor
{
    private const CFB_SIGNATURE = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1";
    private const FREESECT = 0xFFFFFFFF;
    private const ENDOFCHAIN = 0xFFFFFFFE;
    private const FATSECT = 0xFFFFFFFD;
    private const DIFSECT = 0xFFFFFFFC;
    private const MAXREGSECT = 0xFFFFFFFA;

    /**
     * Descriptografa o stream Workbook e grava uma cópia XLS sem senha.
     *
     * O arquivo original não é alterado.
     */
    public function decrypt(
        string $inputPath,
        string $password,
        ?string $outputPath = null
    ): string {
        if (!is_file($inputPath) || !is_readable($inputPath)) {
            throw new RuntimeException('Arquivo XLS não encontrado ou sem permissão de leitura.');
        }

        if (!function_exists('iconv')) {
            throw new RuntimeException('A extensão iconv do PHP é necessária.');
        }

        $file = file_get_contents($inputPath);
        if ($file === false || strlen($file) < 512) {
            throw new RuntimeException('Não foi possível ler o arquivo OLE.');
        }

        $cfb = $this->parseCompoundFile($file);
        $workbook = $this->readRegularStream($file, $cfb, ['Workbook', 'Book']);

        $crypto = $this->parseFilePass($workbook);
        $this->verifyPassword($password, $crypto);

        $plainWorkbook = $this->decryptBiffStream($workbook, $password, $crypto);

        // Escreve o stream descriptografado nos mesmos setores OLE.
        $output = $file;
        $remaining = strlen($plainWorkbook);
        $streamOffset = 0;

        foreach ($cfb['workbookChain'] as $sectorId) {
            if ($remaining <= 0) {
                break;
            }

            $physicalOffset = ($sectorId + 1) * $cfb['sectorSize'];
            $chunkLength = min($cfb['sectorSize'], $remaining);
            $chunk = substr($plainWorkbook, $streamOffset, $chunkLength);

            if ($physicalOffset + $chunkLength > strlen($output)) {
                throw new RuntimeException('Setor OLE fora dos limites do arquivo.');
            }

            $output = substr_replace($output, $chunk, $physicalOffset, $chunkLength);

            $streamOffset += $chunkLength;
            $remaining -= $chunkLength;
        }

        if ($remaining !== 0) {
            throw new RuntimeException('A cadeia de setores OLE é menor que o stream Workbook.');
        }

        $outputPath ??= $this->defaultOutputPath($inputPath);

        if (realpath($outputPath) !== false && realpath($outputPath) === realpath($inputPath)) {
            throw new RuntimeException('O arquivo de saída deve ser diferente do arquivo original.');
        }

        $directory = dirname($outputPath);
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('Não foi possível criar o diretório de saída.');
        }

        if (file_put_contents($outputPath, $output, LOCK_EX) === false) {
            throw new RuntimeException('Não foi possível gravar o XLS descriptografado.');
        }

        @chmod($outputPath, 0600);

        return $outputPath;
    }

    private function defaultOutputPath(string $inputPath): string
    {
        return sys_get_temp_dir() . DIRECTORY_SEPARATOR
            . 'xls-decrypted-' . bin2hex(random_bytes(12)) . '.xls';
    }

    private function u16(string $data, int $offset): int
    {
        if (strlen($data) < $offset + 2) {
            throw new RuntimeException('Estrutura XLS/OLE truncada.');
        }

        return unpack('vvalue', substr($data, $offset, 2))['value'];
    }

    private function u32(string $data, int $offset): int
    {
        if (strlen($data) < $offset + 4) {
            throw new RuntimeException('Estrutura XLS/OLE truncada.');
        }

        return unpack('Vvalue', substr($data, $offset, 4))['value'];
    }

    /**
     * Lê FAT, diretório e a cadeia de setores do stream Workbook/Book.
     * O stream Workbook do arquivo de referência é um stream regular
     * (maior que o mini-stream cutoff).
     */
    private function parseCompoundFile(string $file): array
    {
        if (substr($file, 0, 8) !== self::CFB_SIGNATURE) {
            throw new RuntimeException('O arquivo não possui assinatura OLE Compound File.');
        }

        $majorVersion = $this->u16($file, 26);
        $sectorShift = $this->u16($file, 30);
        $sectorSize = 1 << $sectorShift;
        $miniCutoff = $this->u32($file, 56);

        if (!in_array($sectorSize, [512, 4096], true)) {
            throw new RuntimeException('Tamanho de setor OLE não suportado.');
        }

        $numFatSectors = $this->u32($file, 44);
        $firstDirectorySector = $this->u32($file, 48);
        $firstDifatSector = $this->u32($file, 68);
        $numDifatSectors = $this->u32($file, 72);

        $fatSectorIds = [];
        for ($i = 0; $i < 109; $i++) {
            $id = $this->u32($file, 76 + ($i * 4));
            if ($id < self::MAXREGSECT) {
                $fatSectorIds[] = $id;
            }
        }

        $difatSector = $firstDifatSector;
        $difatVisited = [];

        for ($i = 0; $i < $numDifatSectors; $i++) {
            if ($difatSector >= self::MAXREGSECT || isset($difatVisited[$difatSector])) {
                throw new RuntimeException('Cadeia DIFAT OLE inválida.');
            }

            $difatVisited[$difatSector] = true;
            $sector = $this->readSector($file, $difatSector, $sectorSize);
            $entries = unpack('V*', $sector);
            $entries = array_values($entries);

            for ($j = 0; $j < count($entries) - 1; $j++) {
                if ($entries[$j] < self::MAXREGSECT) {
                    $fatSectorIds[] = $entries[$j];
                }
            }

            $difatSector = $entries[count($entries) - 1];
        }

        if (count($fatSectorIds) < $numFatSectors) {
            throw new RuntimeException('A lista de setores FAT está incompleta.');
        }

        $fatSectorIds = array_slice($fatSectorIds, 0, $numFatSectors);
        $fat = [];

        foreach ($fatSectorIds as $fatSectorId) {
            $entries = unpack('V*', $this->readSector($file, $fatSectorId, $sectorSize));
            foreach ($entries as $entry) {
                $fat[] = $entry;
            }
        }

        $directoryChain = $this->sectorChain($firstDirectorySector, $fat);
        $directory = '';
        foreach ($directoryChain as $sectorId) {
            $directory .= $this->readSector($file, $sectorId, $sectorSize);
        }

        $workbookEntry = null;

        for ($offset = 0; $offset + 128 <= strlen($directory); $offset += 128) {
            $entry = substr($directory, $offset, 128);
            $nameLength = $this->u16($entry, 64);
            $entryType = ord($entry[66]);

            if ($entryType !== 2 || $nameLength < 2 || $nameLength > 64) {
                continue;
            }

            $nameBytes = substr($entry, 0, $nameLength - 2);
            $name = iconv('UTF-16LE', 'UTF-8//IGNORE', $nameBytes);

            if ($name === 'Workbook' || $name === 'Book') {
                $startSector = $this->u32($entry, 116);
                $sizeLow = $this->u32($entry, 120);
                $sizeHigh = $this->u32($entry, 124);

                if ($majorVersion === 3 && $sizeHigh !== 0) {
                    throw new RuntimeException('Stream OLE maior que 4 GB não suportado.');
                }

                $streamSize = $sizeLow + ($sizeHigh * 4294967296);

                $workbookEntry = [
                    'startSector' => $startSector,
                    'size' => (int) $streamSize,
                ];
                break;
            }
        }

        if ($workbookEntry === null) {
            throw new RuntimeException('Stream Workbook/Book não encontrado no arquivo OLE.');
        }

        if ($workbookEntry['size'] < $miniCutoff) {
            throw new RuntimeException(
                'Este XLS usa mini-stream para Workbook; este serviço está direcionado ao stream regular do arquivo analisado.'
            );
        }

        $workbookChain = $this->sectorChain($workbookEntry['startSector'], $fat);
        $requiredSectors = (int) ceil($workbookEntry['size'] / $sectorSize);

        if (count($workbookChain) < $requiredSectors) {
            throw new RuntimeException('Cadeia de setores Workbook incompleta.');
        }

        return [
            'sectorSize' => $sectorSize,
            'workbookSize' => $workbookEntry['size'],
            'workbookChain' => array_slice($workbookChain, 0, $requiredSectors),
        ];
    }

    private function readSector(string $file, int $sectorId, int $sectorSize): string
    {
        $offset = ($sectorId + 1) * $sectorSize;
        $sector = substr($file, $offset, $sectorSize);

        if (strlen($sector) !== $sectorSize) {
            throw new RuntimeException('Setor OLE incompleto ou fora dos limites do arquivo.');
        }

        return $sector;
    }

    private function sectorChain(int $startSector, array $fat): array
    {
        $chain = [];
        $visited = [];
        $sector = $startSector;

        while ($sector < self::MAXREGSECT) {
            if (!array_key_exists($sector, $fat) || isset($visited[$sector])) {
                throw new RuntimeException('Cadeia FAT inválida ou circular.');
            }

            $visited[$sector] = true;
            $chain[] = $sector;
            $sector = $fat[$sector];

            if (count($chain) > count($fat)) {
                throw new RuntimeException('Cadeia FAT excedeu o limite esperado.');
            }
        }

        return $chain;
    }

    private function readRegularStream(string $file, array $cfb, array $candidateNames): string
    {
        $stream = '';

        foreach ($cfb['workbookChain'] as $sectorId) {
            $stream .= $this->readSector($file, $sectorId, $cfb['sectorSize']);
        }

        return substr($stream, 0, $cfb['workbookSize']);
    }

    /**
     * Localiza FILEPASS e interpreta o perfil RC4 CryptoAPI.
     */
    private function parseFilePass(string $workbook): array
    {
        if ($this->u16($workbook, 0) !== 0x0809) {
            throw new RuntimeException('O stream Workbook não começa com um registro BIFF BOF.');
        }

        $firstLength = $this->u16($workbook, 2);
        $offset = 4 + $firstLength;
        $payload = null;

        while ($offset + 4 <= strlen($workbook)) {
            $recordId = $this->u16($workbook, $offset);
            $recordLength = $this->u16($workbook, $offset + 2);

            if ($offset + 4 + $recordLength > strlen($workbook)) {
                throw new RuntimeException('Registro BIFF truncado ao procurar FILEPASS.');
            }

            if ($recordId === 0x002F) {
                $payload = substr($workbook, $offset + 4, $recordLength);
                break;
            }

            if ($recordId === 0x000A) {
                break;
            }

            $offset += 4 + $recordLength;
        }

        if ($payload === null || strlen($payload) < 14) {
            throw new RuntimeException('Registro FILEPASS não encontrado ou incompleto.');
        }

        if ($this->u16($payload, 0) !== 0x0001) {
            throw new RuntimeException('O arquivo não utiliza o tipo de criptografia RC4 esperado.');
        }

        $major = $this->u16($payload, 2);
        $minor = $this->u16($payload, 4);

        if (!in_array($major, [2, 3, 4], true) || $minor !== 2) {
            throw new RuntimeException(
                sprintf('Versão de criptografia não suportada: %d.%d.', $major, $minor)
            );
        }

        $flags = $this->u32($payload, 6);
        if (($flags & 0x00000004) === 0) {
            throw new RuntimeException('O registro FILEPASS não indica CryptoAPI.');
        }

        $headerSize = $this->u32($payload, 10);
        $headerStart = 14;

        if ($headerSize < 32 || $headerStart + $headerSize + 60 > strlen($payload)) {
            throw new RuntimeException('EncryptionHeader inválido ou incompleto.');
        }

        $header = substr($payload, $headerStart, $headerSize);
        $algId = $this->u32($header, 8);
        $algIdHash = $this->u32($header, 12);
        $keySize = $this->u32($header, 16);

        if ($algId !== 0x00006801 || $algIdHash !== 0x00008004) {
            throw new RuntimeException('O arquivo não utiliza RC4/SHA-1 CryptoAPI.');
        }

        if ($keySize === 0) {
            $keySize = 40;
        }

        if ($keySize < 40 || $keySize > 128 || ($keySize % 8) !== 0) {
            throw new RuntimeException('Tamanho de chave RC4 CryptoAPI inválido.');
        }

        $verifierOffset = $headerStart + $headerSize;
        $saltSize = $this->u32($payload, $verifierOffset);

        if ($saltSize !== 16) {
            throw new RuntimeException('Tamanho de salt CryptoAPI inválido.');
        }

        $salt = substr($payload, $verifierOffset + 4, 16);
        $encryptedVerifier = substr($payload, $verifierOffset + 20, 16);
        $verifierHashSize = $this->u32($payload, $verifierOffset + 36);

        if ($verifierHashSize !== 20) {
            throw new RuntimeException('O verificador não utiliza SHA-1 de 20 bytes.');
        }

        $encryptedVerifierHash = substr($payload, $verifierOffset + 40, 20);

        if (strlen($salt) !== 16 || strlen($encryptedVerifier) !== 16
            || strlen($encryptedVerifierHash) !== 20) {
            throw new RuntimeException('Dados do verificador CryptoAPI incompletos.');
        }

        return [
            'major' => $major,
            'minor' => $minor,
            'flags' => $flags,
            'keySize' => $keySize,
            'salt' => $salt,
            'encryptedVerifier' => $encryptedVerifier,
            'encryptedVerifierHash' => $encryptedVerifierHash,
        ];
    }

    private function deriveKey(string $password, string $salt, int $keySize, int $block): string
    {
        $passwordUtf16 = iconv('UTF-8', 'UTF-16LE', $password);

        if ($passwordUtf16 === false) {
            throw new RuntimeException('Não foi possível converter a senha para UTF-16LE.');
        }

        $h0 = hash('sha1', $salt . $passwordUtf16, true);
        $hFinal = hash('sha1', $h0 . pack('V', $block), true);

        if ($keySize === 40) {
            return substr($hFinal, 0, 5) . str_repeat("\0", 11);
        }

        return substr($hFinal, 0, intdiv($keySize, 8));
    }

    private function verifyPassword(string $password, array $crypto): void
    {
        $key = $this->deriveKey(
            $password,
            $crypto['salt'],
            $crypto['keySize'],
            0
        );

        // O estado RC4 é contínuo entre EncryptedVerifier e seu hash.
        $decrypted = $this->rc4(
            $key,
            $crypto['encryptedVerifier'] . $crypto['encryptedVerifierHash']
        );

        $verifier = substr($decrypted, 0, 16);
        $verifierHash = substr($decrypted, 16, 20);
        $calculatedHash = hash('sha1', $verifier, true);

        if (!hash_equals($calculatedHash, $verifierHash)) {
            throw new RuntimeException('Senha incorreta ou verificador CryptoAPI inválido.');
        }
    }

    /**
     * RC4 CryptoAPI aplicado em blocos de 1024 bytes, com rekey por bloco.
     */
    private function decryptBiffStream(string $workbook, string $password, array $crypto): string
    {
        $length = strlen($workbook);
        $masked = '';
        $overlays = [];
        $offset = 0;

        $neverEncrypted = [
            0x0809, // BOF
            0x0194, // UsrExcl
            0x0195, // FileLock
            0x00E1, // InterfaceHdr
            0x0196, // RRDInfo
            0x0138, // RRDHead
        ];

        while ($offset < $length) {
            if ($offset + 4 > $length) {
                throw new RuntimeException('Cabeçalho de registro BIFF incompleto.');
            }

            $header = substr($workbook, $offset, 4);
            $recordId = $this->u16($header, 0);
            $recordLength = $this->u16($header, 2);
            $recordTotal = 4 + $recordLength;

            if ($offset + $recordTotal > $length) {
                throw new RuntimeException(
                    sprintf('Registro BIFF 0x%04X excede o tamanho do Workbook.', $recordId)
                );
            }

            $record = substr($workbook, $offset, $recordTotal);

            if ($recordId === 0x002F) {
                // FILEPASS é removido, mantendo o comprimento do registro.
                $masked .= str_repeat("\0", $recordTotal);
                $replacement = "\0\0" . substr($header, 2, 2)
                    . str_repeat("\0", $recordLength);
                $overlays[] = [$offset, $replacement];
            } elseif (in_array($recordId, $neverEncrypted, true)) {
                $masked .= str_repeat("\0", $recordTotal);
                $overlays[] = [$offset, $record];
            } elseif ($recordId === 0x0085) {
                // BoundSheet8: lbPlyPos (primeiros 4 bytes do payload) não é criptografado.
                if ($recordLength < 4) {
                    throw new RuntimeException('Registro BoundSheet8 inválido.');
                }

                $masked .= str_repeat("\0", 8) . substr($record, 8);
                $overlays[] = [$offset, substr($record, 0, 8)];
            } else {
                // Cabeçalho BIFF não criptografado; payload criptografado.
                $masked .= str_repeat("\0", 4) . substr($record, 4);
                $overlays[] = [$offset, $header];
            }

            $offset += $recordTotal;
        }

        if (strlen($masked) !== $length) {
            throw new RuntimeException('Falha interna ao preparar o fluxo BIFF para RC4.');
        }

        $decrypted = '';
        $blockNumber = 0;

        for ($position = 0; $position < $length; $position += 1024) {
            $chunk = substr($masked, $position, 1024);
            $key = $this->deriveKey(
                $password,
                $crypto['salt'],
                $crypto['keySize'],
                $blockNumber
            );

            $decrypted .= $this->rc4($key, $chunk);
            $blockNumber++;
        }

        foreach ($overlays as [$position, $bytes]) {
            $decrypted = substr_replace($decrypted, $bytes, $position, strlen($bytes));
        }

        return $decrypted;
    }

    /**
     * Implementação RC4 pura em PHP. Recebe uma chave e um bloco de dados.
     */
    private function rc4(string $key, string $data): string
    {
        $keyLength = strlen($key);
        if ($keyLength === 0) {
            throw new RuntimeException('Chave RC4 vazia.');
        }

        $state = range(0, 255);
        $j = 0;

        for ($i = 0; $i < 256; $i++) {
            $j = ($j + $state[$i] + ord($key[$i % $keyLength])) & 0xFF;
            [$state[$i], $state[$j]] = [$state[$j], $state[$i]];
        }

        $i = 0;
        $j = 0;
        $output = '';
        $dataLength = strlen($data);

        for ($n = 0; $n < $dataLength; $n++) {
            $i = ($i + 1) & 0xFF;
            $j = ($j + $state[$i]) & 0xFF;

            [$state[$i], $state[$j]] = [$state[$j], $state[$i]];

            $k = $state[($state[$i] + $state[$j]) & 0xFF];
            $output .= chr(ord($data[$n]) ^ $k);
        }

        return $output;
    }
}

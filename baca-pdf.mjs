
import { readFile, readdir } from 'node:fs/promises';
import path from 'node:path';
import { PDFParse } from 'pdf-parse';

const folders = [
    './storage/corpus',
    './storage/arsip_simulasi_ai'
];

async function main() {
    for (const folder of folders) {
        console.log(`\n========== FOLDER: ${folder} ==========\n`);

        let files;

        try {
            files = await readdir(folder);
        } catch {
            console.log('Folder tidak ditemukan.');
            continue;
        }

        for (const file of files.filter(f => f.toLowerCase().endsWith('.pdf'))) {
            const fullPath = path.join(folder, file);

            console.log(`\n===== ${file} =====\n`);

            const buffer = await readFile(fullPath);
            const parser = new PDFParse({ data: buffer });

            try {
                const result = await parser.getText();
                console.log(result.text);
            } catch (error) {
                console.error('Gagal membaca PDF:', error.message);
            } finally {
                await parser.destroy();
            }
        }
    }
}

main().catch(console.error);
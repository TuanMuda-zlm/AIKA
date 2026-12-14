import { readFile } from 'node:fs/promises';
import path from 'node:path';
import { PDFParse } from 'pdf-parse';

async function extractPdf(filePath) {
    const absPath = path.resolve(filePath);
    const buffer = await readFile(absPath);
    const parser = new PDFParse({ data: buffer });

    try {
        const result = await parser.getText();
        const pages = Array.isArray(result.pages)
            ? result.pages.map((p, idx) => ({
                page: p.num ?? idx + 1,
                text: (p.text ?? '').trim(),
            }))
            : [];

        return {
            ok: true,
            file: path.basename(absPath),
            path: absPath,
            totalPages: result.total ?? (pages.length || 1),
            text: (result.text ?? '').trim(),
            pages,
        };
    } finally {
        await parser.destroy();
    }
}

async function main() {
    const args = process.argv.slice(2);
    if (args.length === 0) {
        console.error(JSON.stringify({ ok: false, error: 'Usage: node extract-pdf-json.mjs <pdf-path> [...]' }));
        process.exit(1);
    }

    const results = [];
    for (const filePath of args) {
        try {
            results.push(await extractPdf(filePath));
        } catch (err) {
            results.push({
                ok: false,
                file: path.basename(filePath),
                path: path.resolve(filePath),
                error: err instanceof Error ? err.message : String(err),
            });
        }
    }

    process.stdout.write(JSON.stringify(results.length === 1 ? results[0] : results));
}

main().catch((err) => {
    console.error(JSON.stringify({ ok: false, error: err instanceof Error ? err.message : String(err) }));
    process.exit(1);
});

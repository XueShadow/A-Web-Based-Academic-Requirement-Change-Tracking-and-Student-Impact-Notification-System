import { cp, mkdir, readFile, writeFile } from 'node:fs/promises';
import { fileURLToPath } from 'node:url';
import { dirname, resolve } from 'node:path';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const resources = resolve(root, 'resources');
const publicDirectory = resolve(root, 'public');
const version = Date.now().toString(36);

function versionImports(source) {
    return source.replace(/(from\s+['"])(\.\/[^'"]+\.js)(['"])/g, `$1$2?v=${version}$3`);
}

await mkdir(resolve(publicDirectory, 'css'), { recursive: true });
await mkdir(resolve(publicDirectory, 'js'), { recursive: true });

await cp(resolve(resources, 'css', 'app.css'), resolve(publicDirectory, 'css', 'app.css'), { force: true });
await writeFile(
    resolve(publicDirectory, 'js', 'app.js'),
    versionImports(await readFile(resolve(resources, 'js', 'app.js'), 'utf8')),
);
await cp(resolve(resources, 'js', 'requirementpulse'), resolve(publicDirectory, 'js', 'requirementpulse'), {
    force: true,
    recursive: true,
});
await writeFile(
    resolve(publicDirectory, 'js', 'requirementpulse', 'views.js'),
    versionImports(await readFile(resolve(resources, 'js', 'requirementpulse', 'views.js'), 'utf8')),
);

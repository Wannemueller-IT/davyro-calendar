import { copyFile, mkdir } from 'node:fs/promises';
import { resolve } from 'node:path';

const source = process.env.DAVYRO_UI_DIR;
if (source) {
    const target = new URL('../resources/public/assets/dist/davyro-ui/', import.meta.url);
    await mkdir(target, { recursive: true });
    for (const [file, name] of [
        ['src/toast/index.js', 'toast.js'],
        ['src/toast/toast.css', 'toast.css'],
        ['src/tokens.css', 'tokens.css'],
    ]) await copyFile(resolve(source, file), new URL(name, target));
    const radii = new URL('radii.css', target);
    try {
        await copyFile(resolve(source, 'src/radii.css'), radii);
    } catch (error) {
        if (error.code !== 'ENOENT') throw error;
        await copyFile(new URL('../resources/public/assets/vendor/davyro-ui/radii.css', import.meta.url), radii);
    }
}

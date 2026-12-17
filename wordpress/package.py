"""Package an existing WordPress build for an isolated staging environment."""
from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED

root = Path(__file__).resolve().parent
output = root / 'packages'
output.mkdir(exist_ok=True)
if not (root / 'theme/app/.vite/manifest.json').exists():
    raise SystemExit('Run npm run build:wp first')

for source, slug in [('theme', 'deyaa-react'), ('plugin', 'deyaa')]:
    target = output / (slug + '.zip')
    with ZipFile(target, 'w', compression=ZIP_DEFLATED) as archive:
        for path in sorted((root / source).rglob('*')):
            if not path.is_file() or path.is_symlink() or path.name.startswith('.'):
                continue
            relative = path.relative_to(root / source)
            if relative.parts[0] == 'app':
                if relative.parts[1] not in {'assets', 'hero', '.vite'} and str(relative) not in {
                    'app/fields.json', 'app/video/eyes.mp4', 'app/video/Timeline 2.mp4'
                }:
                    continue
                if relative.parent.name == 'tank-frames' and path.suffix != '.webp':
                    continue
            elif path.suffix not in {'.php', '.css', '.js', '.json'}:
                continue
            archive.write(path, str(Path(slug) / relative))
    with ZipFile(target) as archive:
        if archive.testzip():
            raise SystemExit('Invalid package')
    print(target)

"""Build a distributable HPR demo from the source export and uploads TAR."""
import argparse
import json
import pathlib
import tarfile
import zipfile

parser = argparse.ArgumentParser()
parser.add_argument('directory', type=pathlib.Path, help='Directory containing snapshot.json, um.json and media.tar.gz')
args = parser.parse_args()
root = args.directory
snapshot = root / 'snapshot.json'
data = json.loads(snapshot.read_text(encoding='utf-8-sig'))
with tarfile.open(root / 'media.tar.gz') as source, zipfile.ZipFile(root / 'media.zip', 'w', compression=zipfile.ZIP_DEFLATED, compresslevel=6) as target:
    names = set()
    for member in source.getmembers():
        path = pathlib.PurePosixPath(member.name)
        if member.isfile() and not path.is_absolute() and '..' not in path.parts:
            target.writestr(member.name, source.extractfile(member).read())
            names.add(member.name)
    for attachment in data['media']:
        if attachment['file'] not in names:
            raise ValueError(f"Missing original image: {attachment['file']}")
        metadata = attachment.get('metadata')
        if isinstance(metadata, dict) and isinstance(metadata.get('sizes'), dict):
            directory = pathlib.PurePosixPath(attachment['file']).parent
            metadata['sizes'] = {key: size for key, size in metadata['sizes'].items() if str(directory / size['file']) in names}
data['posts'] = [post for post in data['posts'] if post['post_type'] != 'wp_global_styles' or post['post_name'] == 'wp-global-styles-' + data['theme']]
snapshot.write_text(json.dumps(data, ensure_ascii=False, indent=2), encoding='utf-8')
print(f"Packaged {len(data['posts'])} records, {len(data['media'])} attachments and {len(names)} files")

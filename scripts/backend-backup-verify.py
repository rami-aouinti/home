#!/usr/bin/env python3
"""Verify backup bundle without extraction or database writes."""
import argparse
import hashlib
import pathlib
import re
import tarfile
import gzip

def verify(root):
    root = pathlib.Path(root)
    if not root.is_dir() or root.is_symlink():
        raise ValueError("Invalid backup directory")
    manifest = root / "SHA256SUMS"
    if manifest.is_symlink() or not manifest.is_file() or manifest.stat().st_size > 4096:
        raise ValueError("Invalid manifest")
    allowed = {"database.sql.gz", "assets.tar.gz", "vault.sql.gz"}
    seen = set()
    for line in manifest.read_text(encoding="ascii").splitlines():
        m = re.fullmatch(r"([0-9a-f]{64})  ([a-z.]+)", line)
        if not m or m[2] not in allowed or m[2] in seen:
            raise ValueError("Invalid checksum entry")
        name = m[2]
        seen.add(name)
        file = root / name
        if file.is_symlink() or not file.is_file():
            raise ValueError("Missing or unsafe backup file")
        with file.open("rb") as stream:
            if hashlib.file_digest(stream, "sha256").hexdigest() != m[1]:
                raise ValueError("Checksum mismatch")
    if not {"database.sql.gz", "assets.tar.gz"} <= seen:
        raise ValueError("Incomplete manifest")
    if (root / "vault.sql.gz").exists() and "vault.sql.gz" not in seen:
        raise ValueError("Unverified vault dump")
    for name in seen - {"assets.tar.gz"}:
        with gzip.open(root / name, "rb") as stream:
            first = stream.read(1)
            if not first:
                raise ValueError("Empty SQL dump")
            while stream.read(1024 * 1024):
                pass
    entries = set()
    with tarfile.open(root / "assets.tar.gz", "r|gz") as archive:
        for member in archive:
            path = pathlib.PurePosixPath(member.name)
            if path.is_absolute() or ".." in path.parts or not path.parts or path.parts[0] not in {"media", "cv", "private-vault"}:
                raise ValueError("Unsafe archive path")
            if not (member.isfile() or member.isdir()) or path in entries:
                raise ValueError("Unsafe or duplicate archive member")
            entries.add(path)
            if member.isfile():
                with archive.extractfile(member) as stream:
                    while stream.read(1024 * 1024):
                        pass
    return {"verified": True, "vaultDump": "vault.sql.gz" in seen, "archiveEntries": len(entries)}

if __name__ == "__main__":
    import json
    parser = argparse.ArgumentParser()
    parser.add_argument("directory")
    args = parser.parse_args()
    try:
        print(json.dumps(verify(args.directory)))
    except (OSError, ValueError, tarfile.TarError, EOFError) as exc:
        parser.exit(1, "Backup verification failed: " + type(exc).__name__ + "\n")

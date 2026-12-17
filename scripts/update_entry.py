#!/usr/bin/env python3
"""Put one release into updates/pkg_sailwaveimport.xml, newest first. Called by release.sh.

Usage: update_entry.py <version> <sha256 of the release zip>
"""
import sys
import xml.etree.ElementTree as ET
from pathlib import Path

REPO = "https://github.com/cramsailing/sailwave-import-manager"
FILE = Path(__file__).resolve().parent.parent / "updates" / "pkg_sailwaveimport.xml"


def main(version, sha256):
    root = ET.parse(FILE).getroot()

    for old in root.findall("update"):
        if old.findtext("version") == version:
            root.remove(old)

    entry = ET.Element("update")

    def add(tag, text=None, parent=entry, **attributes):
        node = ET.SubElement(parent, tag, attributes)
        node.text = text
        return node

    add("name", "Sailwave Import Manager")
    add("description", "Posts Sailwave results to the site unchanged, with checks and a confirmation step.")
    add("element", "pkg_sailwaveimport")
    add("type", "package")
    add("client", "site")
    add("version", version)
    add("infourl", f"{REPO}/releases/tag/v{version}", title="Release notes")
    add("downloadurl", f"{REPO}/releases/download/v{version}/pkg_sailwaveimport-{version}.zip",
        parent=add("downloads"), type="full", format="zip")
    add("sha256", sha256)
    add("tag", "stable", parent=add("tags"))
    add("targetplatform", name="joomla", version=r"6\..*")
    add("php_minimum", "8.3")

    root.insert(0, entry)
    ET.indent(root, space="\t")
    FILE.write_bytes(ET.tostring(root, encoding="utf-8", xml_declaration=True) + b"\n")


if __name__ == "__main__":
    main(*sys.argv[1:])

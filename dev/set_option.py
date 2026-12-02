"""Save the component options on the LOCAL dev site the way a browser would.

Usage: python3 -I dev/set_option.py <inbox_path>
Prints Joomla's messages as JSON. Local development only.
"""
import html
import http.cookiejar
import re
import sys
import urllib.parse
import urllib.request

BASE = "http://localhost:8080/administrator/index.php"
cj = http.cookiejar.CookieJar()
op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cj))


def get(url):
    return op.open(url).read().decode()


def post(url, data):
    return op.open(url, urllib.parse.urlencode(data).encode()).read().decode()


def token(page):
    return re.search(r'name="([0-9a-f]{32})" value="1"', page).group(1)


page = get(BASE)
post(BASE, {"username": "devadmin", "passwd": "dev-admin-password-1", "option": "com_login",
            "task": "login", "return": "", token(page): "1"})
page = get(BASE + "?option=com_config&view=component&component=com_sailwaveimport")
form = re.search(r'<form[^>]*id="component-form".*?</form>', page, re.S).group(0)
data = {}
for m in re.finditer(r"<input[^>]*>", form):
    tag = m.group(0)
    name = re.search(r'name="([^"]*)"', tag)
    if not name:
        continue
    kind = (re.search(r'type="([^"]*)"', tag) or [0, "text"])[1]
    value = html.unescape((re.search(r'value="([^"]*)"', tag) or [0, ""])[1])
    if kind in ("radio", "checkbox") and "checked" not in tag:
        continue
    data[name.group(1)] = value
for m in re.finditer(r'<select[^>]*name="([^"]*)"[^>]*>(.*?)</select>', form, re.S):
    chosen = re.search(r'<option value="([^"]*)"[^>]*selected', m.group(2))
    if chosen:
        data[m.group(1)] = chosen.group(1)
data["jform[inbox_path]"] = sys.argv[1]
data["task"] = "component.apply"
reply = post(BASE + "?option=com_config", data)
print(re.findall(r'"joomla.messages":(\[.*?\])\}', reply)[:1] or re.findall(r'"joomla.messages":(\[.*?\])', reply)[:1])

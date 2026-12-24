import urllib.request
import urllib.error
try:
    response = urllib.request.urlopen('https://palevioletred-hyena-544309.hostingersite.com/admin/api/directory.php?debug=secret123')
    print(response.read().decode())
except urllib.error.HTTPError as e:
    print(e.read().decode())

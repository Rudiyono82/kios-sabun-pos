import os, re

# search the whole public/uploads directory
matches = []
for root, dirs, files in os.walk('public/uploads'):
    for file in files:
        if re.search(r'(karel|handsoap)', file, re.IGNORECASE):
            matches.append(os.path.join(root, file))

print(f'Found {len(matches)} files with karel/handsoap in name:')
for m in matches[:20]:
    print('  ', m)

# Also search for any files starting with B2026073
for root, dirs, files in os.walk('public/uploads'):
    for file in files:
        if file.startswith('B2026073') or file.startswith('B2026'):
            matches.append(os.path.join(root, file))

print(f'\nFiles starting with B2026073 or B2026:')
for m in matches[:20]:
    print('  ', m)

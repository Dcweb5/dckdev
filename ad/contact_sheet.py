from pathlib import Path
from PIL import Image

for fmt, cols, thumb_w in [('landscape', 4, 480), ('vertical', 4, 270)]:
    files = sorted(file for file in (Path(__file__).parent / 'snapshots').glob(f'{fmt}-*.jpg') if 'sheet' not in file.name)
    if not files:
        continue
    images = [Image.open(file).convert('RGB') for file in files]
    ratio = images[0].height / images[0].width
    thumb_h = int(thumb_w * ratio)
    rows = (len(images) + cols - 1) // cols
    sheet = Image.new('RGB', (cols * thumb_w, rows * thumb_h), 'white')
    for idx, image in enumerate(images):
        thumb = image.resize((thumb_w, thumb_h))
        sheet.paste(thumb, ((idx % cols) * thumb_w, (idx // cols) * thumb_h))
    sheet.save(Path(__file__).parent / 'snapshots' / f'{fmt}-sheet.jpg', quality=88)
    print('sheet', fmt, len(images))

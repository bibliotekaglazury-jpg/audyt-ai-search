from PIL import Image

img = Image.open('/Users/stas/Documents/SHOPER_DEV_TIER1_WHITE/apps/audyt-ai-search/chart.png').convert('RGBA')
pixels = img.load()

# Print some pixel values from the top left corner to see what the background is
print("Top-left pixels:")
for y in range(5):
    for x in range(5):
        print(f"({x},{y}): {pixels[x, y]}")

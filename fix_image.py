from PIL import Image

img = Image.open('/Users/stas/Documents/SHOPER_DEV_TIER1_WHITE/apps/audyt-ai-search/chart.png').convert('RGBA')
pixels = img.load()

for y in range(img.height):
    for x in range(img.width):
        r, g, b, a = pixels[x, y]
        # Remove any pixel that is a checkerboard (white and light grey)
        # Checkerboards usually have a repeating pattern, but we can just map all very light greys to white.
        # Alternatively, make the background actually transparent!
        if r > 210 and g > 210 and b > 210:
            diff = max(abs(r-g), abs(r-b), abs(g-b))
            if diff < 20: 
                # Replace with pure white (so it matches the card background)
                pixels[x, y] = (255, 255, 255, 255)

img.save('/Users/stas/Documents/SHOPER_DEV_TIER1_WHITE/apps/audyt-ai-search/chart_fixed.png')
print('Done!')

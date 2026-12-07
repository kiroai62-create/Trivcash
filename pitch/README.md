# TrivCash investor deck

- **`TrivCash-Investor-Deck.pdf`** — the 20-slide deck (16:9, 1920×1080).
- `deck.html` — editable source. Change text here, then re-render.
- `model.py` / `model.json` — the illustrative 3-year financial model behind slide 15 (`python3 pitch/model.py`).
- `assets/` — product screenshots (fictional demo data), `preview/` — PNG of each slide.

Re-render after edits (needs Node and a Chromium/Chrome binary):

```bash
cd backend && npm ci            # provides playwright-core
cd .. && ln -sf ../backend/node_modules pitch/node_modules
node pitch/render.mjs "/path/to/chrome"   # e.g. Google Chrome executable
```

Before sending to investors, fill the orange placeholders: founder names, photos and backgrounds (slides 1, 16, 19), and confirm round size, instrument and valuation (slide 18). Market figures are cited on slide 20; SAM, SOM, pricing and the financial plan are assumptions and are labelled as such.

"""Run against an isolated, seeded local server: python tests/Browser/local_uat.py"""
from pathlib import Path
from playwright.sync_api import sync_playwright

BASE = 'http://127.0.0.1:8097'
OUTPUT = Path('docs/client-changes/screenshots')
OUTPUT.mkdir(parents=True, exist_ok=True)
SIZES = [(1366, 768), (1440, 900), (1920, 1080), (768, 1024), (390, 844)]

with sync_playwright() as playwright:
    browser = playwright.chromium.launch(executable_path=r'C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe', headless=True)
    for width, height in SIZES:
        context = browser.new_context(viewport={'width': width, 'height': height})
        context.route('**/*', lambda route: route.continue_() if route.request.url.startswith(BASE) else route.abort())
        page = context.new_page()
        page.goto(BASE + '/search', wait_until='domcontentloaded')
        page.locator('#searchForm input[name=q]').fill('UAT Event')
        page.screenshot(path=str(OUTPUT / f'search-initial-{width}x{height}.png'))
        page.locator('#searchForm button[type=submit]').click()
        page.wait_for_load_state('domcontentloaded')
        page.get_by_text('1 event found', exact=False).first.wait_for()
        page.get_by_role('button', name='Edit Filters').wait_for(state='visible')
        page.get_by_role('button', name='Show Map').wait_for(state='visible')
        page.screenshot(path=str(OUTPUT / f'search-results-{width}x{height}.png'))
        page.locator('[data-search-event-link]').first.click()
        page.get_by_text('Back to Results', exact=False).first.wait_for()
        page.screenshot(path=str(OUTPUT / f'event-{width}x{height}.png'), full_page=True)
        page.get_by_text('Back to Results', exact=False).first.click()
        assert 'q=UAT' in page.url
        print(f'{width}x{height}: search, count, event and return passed')
        context.close()
    browser.close()

import { beforeAll, describe, expect, it, vi } from 'vitest';

beforeAll(async () => {
  document.body.innerHTML = `
    <form class="site-search">
      <input class="site-search-input" type="search">
      <div class="site-search-results" hidden></div>
    </form>
    <form class="contact-form" action="https://formspree.io/f/maqgqnee">
      <input name="email" value="listener@example.com">
      <textarea name="message">Hello</textarea>
      <button type="submit">Send Message</button>
      <p class="form-status" hidden></p>
    </form>
  `;
  window.BruceHammSite = { formspreeFormId: 'YOUR_FORMSPREE_FORM_ID' };
  await import('../wordpress-theme/bruce-hamm/assets/js/main.js');
});

function form() {
  return document.querySelector('.contact-form');
}

describe('theme contact form', () => {
  it('keeps header search working on the contact page', () => {
    const input = document.querySelector('.site-search-input');
    input.value = 'music';
    input.dispatchEvent(new Event('input'));

    const results = document.querySelector('.site-search-results');
    expect(results.hidden).toBe(false);
    expect(results.textContent).toContain('Music');
  });

  it('uses the form action when the saved Formspree id is still the placeholder', async () => {
    window.BruceHammSite = { formspreeFormId: 'YOUR_FORMSPREE_FORM_ID' };
    form().setAttribute('action', 'https://formspree.io/f/maqgqnee');
    const fetchMock = vi.spyOn(globalThis, 'fetch').mockResolvedValue({
      ok: true,
      json: async () => ({}),
    });

    form().requestSubmit();

    await vi.waitFor(() => {
      expect(fetchMock).toHaveBeenCalled();
    });
    expect(fetchMock.mock.calls[0][0]).toBe('https://formspree.io/f/maqgqnee');
    await vi.waitFor(() => {
      expect(form().querySelector('.form-status').textContent).toBe('Thank you — your message has been sent.');
    });
    fetchMock.mockRestore();
  });

  it('shows the first Formspree field error', async () => {
    window.BruceHammSite = { formspreeFormId: 'abc123xy' };
    const fetchMock = vi.spyOn(globalThis, 'fetch').mockResolvedValue({
      ok: false,
      json: async () => ({ errors: [{ message: 'Email is invalid' }] }),
    });

    form().requestSubmit();

    await vi.waitFor(() => {
      expect(form().querySelector('.form-status').textContent).toBe('Email is invalid');
    });
    const button = form().querySelector('[type="submit"]');
    expect(button.disabled).toBe(false);
    expect(button.textContent).toBe('Send Message');
    fetchMock.mockRestore();
  });

  it('explains where to add the form id when nothing is configured', async () => {
    window.BruceHammSite = { formspreeFormId: 'YOUR_FORMSPREE_FORM_ID' };
    form().removeAttribute('action');
    const fetchMock = vi.spyOn(globalThis, 'fetch').mockResolvedValue({
      ok: true,
      json: async () => ({}),
    });

    form().requestSubmit();

    expect(form().querySelector('.form-status').textContent).toContain('Settings → Bruce Hamm');
    expect(fetchMock).not.toHaveBeenCalled();
    fetchMock.mockRestore();
  });
});

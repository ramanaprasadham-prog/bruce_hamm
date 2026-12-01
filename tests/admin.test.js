import { beforeAll, beforeEach, describe, expect, it } from 'vitest';

const listeners = [];
let mediaFile = null;
let selectHandler = null;

function wrap(nodes) {
  const list = nodes == null ? [] : Array.isArray(nodes) ? nodes.filter(Boolean) : [nodes];
  const api = {
    length: list.length,
    jquery: true,
    each(fn) {
      list.forEach((node) => fn(node));
    },
    first() {
      return wrap(list.slice(0, 1));
    },
    closest(selector) {
      return wrap(list[0] ? list[0].closest(selector) : null);
    },
    find(selector) {
      return wrap(list.flatMap((node) => [...node.querySelectorAll(selector)]));
    },
    val(value) {
      if (value === undefined) return list[0] ? list[0].value : undefined;
      list.forEach((node) => {
        node.value = String(value);
      });
      return api;
    },
    text(value) {
      if (value === undefined) return list[0] ? list[0].textContent : '';
      list.forEach((node) => {
        node.textContent = value;
      });
      return api;
    },
    html(value) {
      list.forEach((node) => {
        node.innerHTML = value;
      });
      return api;
    },
    empty() {
      list.forEach((node) => {
        node.replaceChildren();
      });
      return api;
    },
    clone() {
      return wrap(list[0] ? list[0].cloneNode(true) : null);
    },
    append(child) {
      const node = list[0];
      if (!node) return api;
      if (typeof child === 'string') node.insertAdjacentHTML('beforeend', child);
      else if (child && child.jquery) child.each((element) => node.appendChild(element));
      return api;
    },
    remove() {
      list.forEach((node) => node.remove());
      return api;
    },
    data(key) {
      return list[0] ? list[0].getAttribute(`data-${key}`) : undefined;
    },
  };
  return api;
}

function $(target) {
  if (target === document) {
    return {
      on(event, selector, handler) {
        listeners.push({ event, selector, handler });
      },
    };
  }
  if (typeof target === 'string') return wrap([...document.querySelectorAll(target)]);
  if (target instanceof Element) return wrap(target);
  return wrap([]);
}

function installAdminGlobals() {
  globalThis.jQuery = $;
  globalThis.wp = {
    media() {
      return {
        on(event, handler) {
          if (event === 'select') selectHandler = handler;
        },
        open() {},
        state() {
          return {
            get() {
              return {
                first() {
                  return { toJSON: () => mediaFile };
                },
              };
            },
          };
        },
      };
    },
  };
}

function click(target) {
  const element = typeof target === 'string' ? document.querySelector(target) : target;
  listeners
    .filter((listener) => listener.event === 'click' && element.matches(listener.selector))
    .forEach((listener) => listener.handler.call(element, { preventDefault() {} }));
}

function chooseMedia(selector, file) {
  mediaFile = file;
  selectHandler = null;
  click(selector);
  selectHandler();
}

beforeAll(async () => {
  installAdminGlobals();
  await import('../wordpress-theme/bruce-hamm/assets/js/admin.js');
});

beforeEach(() => {
  document.body.innerHTML = `
    <form id="post">
      <table id="bruce-tracks">
        <tbody>
          <tr>
            <td><input class="track-audio-id" value="9"></td>
            <td><span class="track-audio-name">Morning.mp3</span></td>
            <td><button type="button" class="bruce-select-audio">Select</button></td>
            <td><button type="button" class="bruce-remove-track">Remove</button></td>
            <td><button type="button" class="bruce-add-track">Add</button></td>
          </tr>
        </tbody>
      </table>
      <input id="event_poster" value="">
      <input id="event_poster_alt" value="">
      <button type="button" class="bruce-select-poster">Poster</button>
      <input id="video_channel_image" name="video_channel_image" value="0">
      <span id="video_channel_image_preview"></span>
      <button type="button" class="bruce-select-image-field" data-target="#video_channel_image" data-preview="#video_channel_image_preview">Choose</button>
      <button type="button" class="bruce-clear-image-field" data-target="#video_channel_image" data-preview="#video_channel_image_preview">Remove</button>
    </form>
  `;
});

describe('album tracks', () => {
  it('adds a blank track without copying the selected file', () => {
    click('.bruce-add-track');

    const rows = document.querySelectorAll('#bruce-tracks tbody tr');
    expect(rows).toHaveLength(2);
    expect(rows[1].querySelector('.track-audio-id').value).toBe('');
    expect(rows[1].querySelector('.track-audio-name').textContent).toBe('No file selected');
    expect(rows[0].querySelector('.track-audio-id').value).toBe('9');
  });

  it('clears the only remaining track instead of leaving the table empty', () => {
    click('.bruce-remove-track');

    const rows = document.querySelectorAll('#bruce-tracks tbody tr');
    expect(rows).toHaveLength(1);
    expect(rows[0].querySelector('.track-audio-id').value).toBe('');
    expect(rows[0].querySelector('.track-audio-name').textContent).toBe('No file selected');
  });

  it('removes one track when another track remains', () => {
    click('.bruce-add-track');
    click(document.querySelectorAll('.bruce-remove-track')[1]);

    const rows = document.querySelectorAll('#bruce-tracks tbody tr');
    expect(rows).toHaveLength(1);
    expect(rows[0].querySelector('.track-audio-id').value).toBe('9');
  });

  it('stores the audio file chosen from the library', () => {
    chooseMedia('.bruce-select-audio', { id: 42, filename: 'Jogia.mp3' });

    expect(document.querySelector('.track-audio-id').value).toBe('42');
    expect(document.querySelector('.track-audio-name').textContent).toBe('Jogia.mp3');
  });

  it('updates the clicked track and falls back when the file has no filename', () => {
    click('.bruce-add-track');
    const button = document.querySelectorAll('.bruce-select-audio')[1];
    mediaFile = { id: 7, title: 'Bilaskhani' };
    selectHandler = null;
    click(button);
    selectHandler();

    const rows = document.querySelectorAll('#bruce-tracks tbody tr');
    expect(rows[0].querySelector('.track-audio-name').textContent).toBe('Morning.mp3');
    expect(rows[1].querySelector('.track-audio-id').value).toBe('7');
    expect(rows[1].querySelector('.track-audio-name').textContent).toBe('Bilaskhani');

    chooseMedia('.bruce-select-audio', { id: 8 });
    expect(rows[0].querySelector('.track-audio-id').value).toBe('8');
    expect(rows[0].querySelector('.track-audio-name').textContent).toBe('Selected');
  });
});

describe('event poster', () => {
  it('fills an empty poster description from the selected image', () => {
    chooseMedia('.bruce-select-poster', {
      url: 'https://brucehamm.com/poster.jpg',
      alt: 'Bruce Hamm on stage',
    });

    expect(document.querySelector('#event_poster').value).toBe('https://brucehamm.com/poster.jpg');
    expect(document.querySelector('#event_poster_alt').value).toBe('Bruce Hamm on stage');
  });

  it('does not replace a poster description the editor already wrote', () => {
    document.querySelector('#event_poster_alt').value = 'Written caption';
    chooseMedia('.bruce-select-poster', {
      url: 'https://brucehamm.com/poster.jpg',
      alt: 'Library alt',
    });

    expect(document.querySelector('#event_poster_alt').value).toBe('Written caption');
  });

  it('uses the file title when the selected poster has no alt text', () => {
    chooseMedia('.bruce-select-poster', {
      url: 'https://brucehamm.com/poster.jpg',
      title: 'Festival poster',
    });

    expect(document.querySelector('#event_poster_alt').value).toBe('Festival poster');
  });
});

describe('channel photo', () => {
  it('escapes the preview address and records that the editor chose a photo', () => {
    chooseMedia('.bruce-select-image-field', {
      id: 15,
      url: 'https://cdn.example/a.jpg?x=1&y="2"<tag>',
      sizes: { medium: { url: 'https://cdn.example/a-300.jpg?x=1&y="2"<tag>' } },
    });

    const preview = document.querySelector('#video_channel_image_preview');
    const image = preview.querySelector('img');
    expect(document.querySelector('#video_channel_image').value).toBe('15');
    expect(image.getAttribute('src')).toBe('https://cdn.example/a-300.jpg?x=1&y="2"<tag>');
    expect(preview.querySelectorAll('img')).toHaveLength(1);
    expect(document.querySelector('input[name="video_channel_image_touched"]').value).toBe('1');
  });

  it('marks the field when the photo is removed and clears the preview', () => {
    document.querySelector('#video_channel_image_preview').innerHTML = '<img src="old.jpg" alt="">';
    click('.bruce-clear-image-field');

    expect(document.querySelector('#video_channel_image').value).toBe('');
    expect(document.querySelector('#video_channel_image_preview').innerHTML).toBe('');
    expect(document.querySelector('input[name="video_channel_image_touched"]').value).toBe('1');
  });

  it('updates the existing touched flag instead of adding another one', () => {
    click('.bruce-clear-image-field');
    click('.bruce-clear-image-field');

    const flags = document.querySelectorAll('input[name="video_channel_image_touched"]');
    expect(flags).toHaveLength(1);
    expect(flags[0].value).toBe('1');
  });
});

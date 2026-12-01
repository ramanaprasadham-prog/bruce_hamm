(function (blocks, element, blockEditor) {
  var el = element.createElement;
  var useBlockProps = blockEditor.useBlockProps;

  blocks.registerBlockType('bruce-hamm/chapter', {
    title: 'Biography chapter',
    description: 'A dated section of the biography.',
    icon: 'book-alt',
    category: 'text',
    keywords: ['biography', 'chapter', 'year'],
    attributes: {
      year: { type: 'string', default: '' },
      heading: { type: 'string', default: '' },
      text: { type: 'string', default: '' },
    },
    edit: function (props) {
      var attrs = props.attributes;
      return el(
        'div',
        useBlockProps({ className: 'bruce-chapter-editor' }),
        el('p', { className: 'bruce-chapter-label' }, 'Biography chapter'),
        el('label', { htmlFor: 'bruce-year-' + props.clientId }, 'Year or label'),
        el('input', {
          id: 'bruce-year-' + props.clientId,
          type: 'text',
          value: attrs.year,
          onChange: function (event) {
            props.setAttributes({ year: event.target.value });
          },
        }),
        el('label', { htmlFor: 'bruce-heading-' + props.clientId }, 'Heading'),
        el('input', {
          id: 'bruce-heading-' + props.clientId,
          type: 'text',
          value: attrs.heading,
          onChange: function (event) {
            props.setAttributes({ heading: event.target.value });
          },
        }),
        el('label', { htmlFor: 'bruce-text-' + props.clientId }, 'Text'),
        el('textarea', {
          id: 'bruce-text-' + props.clientId,
          rows: 6,
          value: attrs.text,
          onChange: function (event) {
            props.setAttributes({ text: event.target.value });
          },
        })
      );
    },
    save: function () {
      return null;
    },
  });
})(window.wp.blocks, window.wp.element, window.wp.blockEditor);

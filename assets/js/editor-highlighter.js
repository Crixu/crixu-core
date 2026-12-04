(function (wp) {
  const { registerFormatType, toggleFormat } = wp.richText;
  const { RichTextToolbarButton } = wp.blockEditor;
  const { createElement } = wp.element;

  const FORMAT_NAME = 'crixu/highlighter';

  registerFormatType(FORMAT_NAME, {
    title: 'Highlighter',
    tagName: 'mark',
    className: 'crixu-hl',
    edit: function ({ isActive, value, onChange }) {
      return createElement(RichTextToolbarButton, {
        icon: 'admin-customizer',
        title: 'Textmarker Highlighter',
        isActive: isActive,
        onClick: function () {
          onChange(toggleFormat(value, { type: FORMAT_NAME }));
        },
      });
    },
  });
})(window.wp);

import domReady from '@wordpress/dom-ready';
import { registerPlugin } from '@wordpress/plugins';
import { PluginDocumentSettingPanel } from '@wordpress/editor';
import { useSelect, useDispatch } from '@wordpress/data';
import { registerBlockType } from '@wordpress/blocks';
import { createElement, useState } from '@wordpress/element';
import { MediaUpload, MediaUploadCheck, useBlockProps, RichText, InspectorControls } from '@wordpress/block-editor';
import {
  PanelBody, Button,
  TextControl as WPTextControl,
  TextareaControl as WPTextareaControl,
  SelectControl as WPSelectControl,
  ToggleControl as WPToggleControl,
  FocalPointPicker as WPFocalPointPicker,
} from '@wordpress/components';

// Attribute definitions (incl. defaults) live in block-attributes.json so the
// server (app/blocks.php) registers the exact same defaults — otherwise values
// equal to a default are never saved and silently vanish on the front end.
import blockAttributes from './block-attributes.json';

const el = createElement;

// WordPress 6.7/6.8 deprecated the old default size (36px) and the built-in
// bottom margin of form controls (removed in WP 7.0/7.1). Opt every control
// into the new behaviour once, here, and keep the old 8px spacing via the
// .sg-control wrapper (see resources/css/editor.css + app/setup.php) so the
// block forms keep their layout.
const withNextDefaults = (Component, { size = true } = {}) => (props) =>
  el('div', { className: 'sg-control' },
    el(Component, { __nextHasNoMarginBottom: true, ...(size ? { __next40pxDefaultSize: true } : {}), ...props })
  );
const TextControl      = withNextDefaults(WPTextControl);
const SelectControl    = withNextDefaults(WPSelectControl);
const TextareaControl  = withNextDefaults(WPTextareaControl, { size: false });
const ToggleControl    = withNextDefaults(WPToggleControl, { size: false });
const FocalPointPicker = withNextDefaults(WPFocalPointPicker, { size: false });

const ImageSelect = ({ value, onChange, label }) => {
  return el('div', { style: { marginBottom: 20 } },
    el('p', { style: { margin: '0 0 8px 0', fontSize: '12px', fontWeight: '600', textTransform: 'uppercase', color: '#555' } }, label),
    el(MediaUploadCheck, null,
      el(MediaUpload, {
        onSelect: (media) => onChange({ id: media.id, url: media.url }),
        allowedTypes: ['image'],
        value: value?.id,
        render: ({ open }) => el(Button, { isSecondary: true, onClick: open }, value?.id ? 'Replace Image' : 'Select Image')
      })
    ),
    value?.url ? el('img', { src: value.url, style: { marginTop: 10, maxWidth: '150px', display: 'block', borderRadius: '4px', border: '1px solid #ddd' } }) : null
  );
};

const FormField = ({ label, children }) => {
  return el('div', { style: { marginBottom: '16px', background: '#fff', padding: '16px', border: '1px solid #e2e4e7', borderRadius: '4px' } },
    children
  );
};

const WysiwygField = ({ label, value, onChange, placeholder }) => {
  const [isHtmlMode, setIsHtmlMode] = useState(false);

  return el(FormField, null,
    el('div', { style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '8px' } },
      el('p', { style: { margin: '0', fontSize: '12px', fontWeight: '600', textTransform: 'uppercase', color: '#555' } }, label),
      el(Button, { 
        isSmall: true, 
        variant: 'link', 
        onClick: () => setIsHtmlMode(!isHtmlMode) 
      }, isHtmlMode ? 'Toon WYSIWYG' : 'Bewerk HTML')
    ),
    isHtmlMode 
      ? el(TextareaControl, {
          value: value,
          onChange: onChange,
          placeholder: placeholder || 'Typ hier (HTML toegestaan)...',
          style: { fontFamily: 'monospace', fontSize: '13px' }
        })
      : el(RichText, {
          tagName: 'div',
          value: value,
          onChange: onChange,
          placeholder: placeholder || 'Typ hier...',
          style: { border: '1px solid #757575', padding: '12px', borderRadius: '4px', background: '#fff', minHeight: '80px', fontFamily: 'sans-serif', fontSize: '14px' }
        })
  );
};

const BlockEditorForm = ({ title, children }) => {
  const blockProps = useBlockProps({
    style: { 
      border: '1px solid #1e1e1e', 
      padding: '24px', 
      background: '#f8f9f9', 
      fontFamily: 'sans-serif',
      marginBottom: '24px',
      borderRadius: '8px'
    }
  });

  return el('div', blockProps,
    el('div', { style: { marginBottom: '24px', paddingBottom: '16px', borderBottom: '1px solid #ddd', display: 'flex', alignItems: 'center', gap: '8px' } },
      el('span', { style: { background: '#1e1e1e', color: '#fff', padding: '4px 8px', borderRadius: '4px', fontSize: '11px', fontWeight: 'bold' } }, 'BLOCK'),
      el('h3', { style: { margin: 0, fontSize: '16px', color: '#1e1e1e' } }, title)
    ),
    children
  );
};


// ── Studio Glimlach site palette ────────────────────────────────────────────
const SG_PALETTE = [
  { label: 'Crème-zand',        value: '#F7F4EB' },
  { label: 'Wit linnen',        value: '#FDFCF8' },
  { label: 'Zand donker',       value: '#ECE5D3' },
  { label: 'Groen-grijs',       value: '#C9CBB3' },
  { label: 'Salie-blauw',       value: '#8FA4A6' },
  { label: 'Eucalyptus-olijf',  value: '#4A5844' },
  { label: 'Wit',               value: '#ffffff' },
];

const LS_KEY = 'sg_custom_palette';

const loadCustomColors = () => {
  try { return JSON.parse(localStorage.getItem(LS_KEY) || '[]'); }
  catch { return []; }
};

const isValidColor = (v) =>
  /^#([0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})$/i.test(v.trim()) ||
  /^rgba?\(\s*\d/.test(v.trim());

// ── Single swatch (shared between fixed + custom rows) ───────────────────────
const Swatch = ({ colorVal, label, selected, onSelect, onDelete }) =>
  el('div', {
    key: colorVal,
    style: { position: 'relative', width: '28px', height: '28px', flexShrink: 0 }
  },
    el('button', {
      title: label || colorVal,
      onClick: onSelect,
      style: {
        width: '28px', height: '28px', borderRadius: '50%',
        background: colorVal,
        border: selected ? '3px solid #1e1e1e' : '2px solid rgba(0,0,0,0.15)',
        cursor: 'pointer', padding: 0, display: 'block',
        boxShadow: selected ? '0 0 0 2px #fff inset' : 'none',
      }
    }),
    // Delete button — only rendered for custom colours
    onDelete && el('button', {
      title: 'Verwijder',
      onClick: (e) => { e.stopPropagation(); onDelete(); },
      style: {
        position: 'absolute', top: '-5px', right: '-5px',
        width: '14px', height: '14px', borderRadius: '50%',
        background: '#c0392b', color: '#fff', border: 'none',
        fontSize: '9px', lineHeight: '14px', textAlign: 'center',
        cursor: 'pointer', padding: 0, display: 'flex',
        alignItems: 'center', justifyContent: 'center', fontWeight: 'bold',
      }
    }, '×')
  );

// ── Single colour picker row ─────────────────────────────────────────────────
const SgColorPicker = ({ label, value, onChange, customColors, onAddColor, onRemoveColor }) => {
  const [inputVal, setInputVal] = useState('');

  const handleAdd = () => {
    const trimmed = inputVal.trim();
    if (!isValidColor(trimmed)) return;
    // Avoid exact duplicates in fixed or custom list
    const allValues = [...SG_PALETTE.map(s => s.value), ...customColors.map(s => s.value)];
    if (!allValues.includes(trimmed)) {
      onAddColor({ label: trimmed, value: trimmed });
    }
    onChange(trimmed);
    setInputVal('');
  };

  const handleInputChange = (v) => {
    setInputVal(v);
    // Live-apply when it looks like a valid color while typing
    if (isValidColor(v)) onChange(v.trim());
  };

  return el('div', { style: { marginBottom: '24px' } },
    el('p', { style: {
      margin: '0 0 8px', fontSize: '11px', fontWeight: '700',
      textTransform: 'uppercase', letterSpacing: '0.1em', color: '#555'
    } }, label),

    // ── Fixed site palette ──
    el('div', { style: { display: 'flex', flexWrap: 'wrap', gap: '8px', marginBottom: '6px' } },
      SG_PALETTE.map(({ label: l, value: v }) =>
        el(Swatch, {
          key: v, colorVal: v, label: l,
          selected: value === v,
          onSelect: () => { onChange(v); setInputVal(''); },
          onDelete: null,
        })
      )
    ),

    // ── Custom colours (deletable) ──
    customColors.length > 0 && el('div', null,
      el('p', { style: {
        margin: '10px 0 6px', fontSize: '10px', letterSpacing: '0.1em',
        textTransform: 'uppercase', color: '#999'
      }}, 'Eigen kleuren'),
      el('div', { style: { display: 'flex', flexWrap: 'wrap', gap: '8px', marginBottom: '6px' } },
        customColors.map(({ label: l, value: v }) =>
          el(Swatch, {
            key: v, colorVal: v, label: l,
            selected: value === v,
            onSelect: () => { onChange(v); setInputVal(''); },
            onDelete: () => onRemoveColor(v),
          })
        )
      )
    ),

    // ── Free input + Add button ──
    el('div', { style: { display: 'flex', alignItems: 'center', gap: '6px', marginTop: '10px' } },
      el('div', { style: {
        width: '28px', height: '28px', borderRadius: '4px', flexShrink: 0,
        background: isValidColor(inputVal) ? inputVal.trim() : (value || '#fff'),
        border: '1px solid rgba(0,0,0,0.2)',
      }}),
      el('input', {
        type: 'text',
        value: inputVal,
        placeholder: '#F2E9DE  of  rgba(0,0,0,0.5)',
        onChange: (e) => handleInputChange(e.target.value),
        onKeyDown: (e) => { if (e.key === 'Enter') handleAdd(); },
        style: {
          flex: 1, padding: '6px 10px', border: '1px solid #ddd',
          borderRadius: '4px', fontFamily: 'monospace', fontSize: '12px',
          color: '#1e1e1e', background: '#fafafa',
        }
      }),
      el('button', {
        onClick: handleAdd,
        title: 'Voeg toe aan palet',
        disabled: !isValidColor(inputVal),
        style: {
          padding: '6px 10px', background: isValidColor(inputVal) ? '#1e1e1e' : '#ddd',
          color: '#fff', border: 'none', borderRadius: '4px',
          fontSize: '16px', lineHeight: 1, cursor: isValidColor(inputVal) ? 'pointer' : 'default',
          transition: 'background 0.2s', flexShrink: 0,
        }
      }, '+')
    )
  );
};

// ── Sidebar panel — manages shared custom palette ────────────────────────────
const ColorPanel = ({ backgroundColor, textColor, onChangeBackground, onChangeText }) => {
  const [customColors, setCustomColors] = useState(() => loadCustomColors());

  const addCustomColor = (swatch) => {
    setCustomColors(prev => {
      const next = [...prev, swatch];
      try { localStorage.setItem(LS_KEY, JSON.stringify(next)); } catch {}
      return next;
    });
  };

  const removeCustomColor = (colorVal) => {
    setCustomColors(prev => {
      const next = prev.filter(s => s.value !== colorVal);
      try { localStorage.setItem(LS_KEY, JSON.stringify(next)); } catch {}
      return next;
    });
  };

  return el(InspectorControls, null,
    el(PanelBody, { title: 'Kleuren', initialOpen: true },
      el(SgColorPicker, {
        label: 'Achtergrondkleur',
        value: backgroundColor,
        onChange: onChangeBackground,
        customColors,
        onAddColor: addCustomColor,
        onRemoveColor: removeCustomColor,
      }),
      el(SgColorPicker, {
        label: 'Tekstkleur',
        value: textColor,
        onChange: onChangeText,
        customColors,
        onAddColor: addCustomColor,
        onRemoveColor: removeCustomColor,
      })
    )
  );
};

// Shared typography control: lets every block override its main heading's
// font and size. Both default to "Standaard" (the block's own styling) —
// nothing changes until an editor explicitly picks something else.
// The list comes from PHP (app/fonts.php → window.sgFontOptions): the theme's
// built-in fonts plus any added under Weergave → Lettertypen. The literal
// list below is only a fallback in case that inline script is missing.
const FONT_FAMILY_OPTIONS = Array.isArray(window.sgFontOptions) && window.sgFontOptions.length ? window.sgFontOptions : [
  { label: 'Standaard', value: '' },
  { label: 'Great Vibes (titels, handschrift)', value: 'script' },
  { label: 'Montserrat (tekst)', value: 'sans' },
  { label: 'Cormorant Garamond (klassiek serif)', value: 'cormorant' },
  { label: 'Petit Formal Script (sierlijk)', value: 'petit' },
  { label: 'Inter (strak)', value: 'inter' },
];

const TypographyPanel = ({ fontFamily, fontSize, onChangeFontFamily, onChangeFontSize }) => {
  return el(InspectorControls, null,
    el(PanelBody, { title: 'Lettertype', initialOpen: false },
      el(SelectControl, {
        label: 'Lettertype (koptekst)',
        value: fontFamily || '',
        options: FONT_FAMILY_OPTIONS,
        onChange: onChangeFontFamily,
      }),
      el(TextControl, {
        label: 'Lettergrootte (koptekst, in px)',
        type: 'number',
        min: '10',
        placeholder: 'Standaard',
        value: fontSize ? String(fontSize) : '',
        onChange: v => onChangeFontSize(v ? Math.max(10, parseInt(v) || 0) : 0),
        help: 'Leeg = standaard, responsieve grootte.',
      })
    )
  );
};

// Shared quote control: lets a block offer an optional quote (own text,
// font, size and colour), independent of its heading. Empty text means
// no quote renders at all.
const QuotePanel = ({ title = 'Quote', fontFamily, fontSize, color, onChangeFontFamily, onChangeFontSize, onChangeColor, showColor = true }) => {
  const [customColors, setCustomColors] = useState(() => loadCustomColors());

  const addCustomColor = (swatch) => {
    setCustomColors(prev => {
      const next = [...prev, swatch];
      try { localStorage.setItem(LS_KEY, JSON.stringify(next)); } catch {}
      return next;
    });
  };

  const removeCustomColor = (colorVal) => {
    setCustomColors(prev => {
      const next = prev.filter(s => s.value !== colorVal);
      try { localStorage.setItem(LS_KEY, JSON.stringify(next)); } catch {}
      return next;
    });
  };

  return el(InspectorControls, null,
    el(PanelBody, { title, initialOpen: false },
      el(SelectControl, {
        label: 'Lettertype',
        value: fontFamily || '',
        options: FONT_FAMILY_OPTIONS,
        onChange: onChangeFontFamily,
      }),
      el(TextControl, {
        label: 'Lettergrootte (in px)',
        type: 'number',
        min: '10',
        placeholder: 'Standaard',
        value: fontSize ? String(fontSize) : '',
        onChange: v => onChangeFontSize(v ? Math.max(10, parseInt(v) || 0) : 0),
        help: 'Leeg = standaard grootte.',
      }),
      showColor && el(SgColorPicker, {
        label: 'Kleur',
        value: color,
        onChange: onChangeColor,
        customColors,
        onAddColor: addCustomColor,
        onRemoveColor: removeCustomColor,
      })
    )
  );
};

// Several colour pickers in one sidebar panel: colors = [{ label, value, onChange }].
const ColorsPanel = ({ title = 'Kleuren', colors, initialOpen = true }) => {
  const [customColors, setCustomColors] = useState(() => loadCustomColors());
  const save = (next) => { try { localStorage.setItem(LS_KEY, JSON.stringify(next)); } catch {} return next; };
  return el(InspectorControls, null,
    el(PanelBody, { title, initialOpen },
      ...colors.map((c, i) => el(SgColorPicker, {
        key: i,
        label: c.label,
        value: c.value,
        onChange: c.onChange,
        customColors,
        onAddColor: sw => setCustomColors(prev => save([...prev, sw])),
        onRemoveColor: v => setCustomColors(prev => save(prev.filter(s => s.value !== v))),
      }))
    )
  );
};

// Pick several images at once (or add/remove/reorder them): value = [{ id, url, caption? }].
const GalleryField = ({ label, value = [], onChange, help, captions = false }) => {
  const images = Array.isArray(value) ? value : [];
  const move = (from, to) => {
    if (to < 0 || to >= images.length) return;
    const next = [...images];
    const [m] = next.splice(from, 1);
    next.splice(to, 0, m);
    onChange(next);
  };
  return el(FormField, null,
    el('p', { style: { margin: '0 0 8px 0', fontSize: '12px', fontWeight: '600', textTransform: 'uppercase', color: '#555' } }, `${label} (${images.length})`),
    help && el('p', { style: { fontSize: '12px', color: '#777', margin: '0 0 10px' } }, help),
    el('div', { style: { display: 'grid', gridTemplateColumns: `repeat(auto-fill, minmax(${captions ? 170 : 110}px, 1fr))`, gap: '10px', marginBottom: '12px' } },
      ...images.map((img, i) => el('div', { key: img.id || i, style: { position: 'relative', border: '1px solid #ddd', borderRadius: '4px', overflow: 'hidden', background: '#fff' } },
        el('img', { src: img.url, style: { width: '100%', height: '90px', objectFit: 'cover', display: 'block' } }),
        el('div', { style: { display: 'flex', justifyContent: 'space-between', padding: '4px' } },
          el(Button, { size: 'small', disabled: i === 0, onClick: () => move(i, i - 1), label: 'Naar voren' }, '←'),
          el(Button, { size: 'small', isDestructive: true, onClick: () => onChange(images.filter((_, j) => j !== i)), label: 'Verwijderen' }, '✕'),
          el(Button, { size: 'small', disabled: i === images.length - 1, onClick: () => move(i, i + 1), label: 'Naar achteren' }, '→')
        ),
        captions && el('div', { style: { padding: '0 6px' } },
          el(TextControl, {
            label: 'Onderschrift',
            value: img.caption || '',
            onChange: caption => onChange(images.map((x, j) => j === i ? { ...x, caption } : x)),
          })
        )
      ))
    ),
    el(MediaUploadCheck, null,
      el(MediaUpload, {
        onSelect: (media) => onChange((Array.isArray(media) ? media : [media]).map(m => ({
          ...images.find(img => img.id === m.id),
          id: m.id,
          url: m.sizes?.large?.url || m.url,
        }))),
        allowedTypes: ['image'],
        multiple: true,
        gallery: true,
        value: images.map(i => i.id),
        render: ({ open }) => el(Button, { variant: 'secondary', onClick: open }, images.length ? 'Foto\'s kiezen / wijzigen' : 'Foto\'s kiezen')
      })
    )
  );
};

// Inline group of controls on one row.
const Row = (...children) => el('div', { style: { display: 'grid', gridTemplateColumns: `repeat(${children.length}, 1fr)`, gap: '12px', alignItems: 'end' } }, ...children);

// Shared "button" settings: text + opens booking form or goes to a URL.
const ButtonFields = ({ title, text, action, url, onText, onAction, onUrl }) =>
  el(FormField, null,
    el('p', { style: { fontWeight: '600', fontSize: '12px', textTransform: 'uppercase', letterSpacing: '0.1em', color: '#555', margin: '0 0 10px' } }, title),
    Row(
      el(TextControl, { label: 'Tekst (leeg = geen knop)', value: text, onChange: onText }),
      el(SelectControl, { label: 'Actie', value: action || 'url', options: [
        { label: 'Gaat naar een pagina (URL)', value: 'url' },
        { label: 'Opent het boekingsformulier', value: 'booking' },
      ], onChange: onAction })
    ),
    (action || 'url') === 'url' && el(TextControl, { label: 'URL', value: url, onChange: onUrl, placeholder: '/portfolio/' })
  );

domReady(() => {
  // Hero carousel (Studio Smile homepage opener)
  registerBlockType('sg/hero-carousel', {
    title: 'Foto carrousel (opening)', icon: 'images-alt2', category: 'theme',
    description: 'Grote fotocarrousel bovenaan de pagina met twee knoppen in het midden.',
    attributes: blockAttributes['sg/hero-carousel'],
    edit: ({ attributes: a, setAttributes: set }) =>
      el('div', null,
        el(ColorsPanel, { colors: [
          { label: 'Knop 1 achtergrond', value: a.button1Bg, onChange: v => set({ button1Bg: v }) },
          { label: 'Knop 1 tekst',       value: a.button1Fg, onChange: v => set({ button1Fg: v }) },
          { label: 'Knop 2 achtergrond', value: a.button2Bg, onChange: v => set({ button2Bg: v }) },
          { label: 'Knop 2 tekst',       value: a.button2Fg, onChange: v => set({ button2Fg: v }) },
          { label: 'Tekst over de foto\'s', value: a.textColor, onChange: v => set({ textColor: v }) },
        ] }),
        el(TypographyPanel, {
          fontFamily: a.fontFamily, fontSize: a.fontSize,
          onChangeFontFamily: v => set({ fontFamily: v }), onChangeFontSize: v => set({ fontSize: v }),
        }),
        el(QuotePanel, {
          title: 'Lettertype ondertitel',
          fontFamily: a.subtextFontFamily, fontSize: a.subtextFontSize, color: a.subtextColor,
          onChangeFontFamily: v => set({ subtextFontFamily: v }), onChangeFontSize: v => set({ subtextFontSize: v }), onChangeColor: v => set({ subtextColor: v }),
        }),
        el(QuotePanel, {
          title: 'Lettertype knoppen',
          fontFamily: a.buttonFontFamily, fontSize: a.buttonFontSize, showColor: false,
          onChangeFontFamily: v => set({ buttonFontFamily: v }), onChangeFontSize: v => set({ buttonFontSize: v }),
        }),
        el(BlockEditorForm, { title: 'Foto carrousel' },
          el(GalleryField, { label: 'Foto\'s', value: a.images, onChange: v => set({ images: v }), help: 'Kies meerdere foto\'s; met ← → verander je de volgorde.' }),
          el(FormField, null,
            Row(
              el(SelectControl, { label: 'Foto\'s naast elkaar (desktop)', value: String(a.slidesPerView), options: [
                { label: '1 foto', value: '1' }, { label: '2 foto\'s', value: '2' }, { label: '3 foto\'s', value: '3' },
              ], onChange: v => set({ slidesPerView: parseInt(v) }) }),
              el(SelectControl, { label: 'Hoogte', value: a.height, options: [
                { label: 'Volledig scherm', value: 'full' }, { label: 'Groot', value: 'tall' }, { label: 'Middel', value: 'medium' },
              ], onChange: v => set({ height: v }) }),
              el(TextControl, { label: 'Wissel elke (seconden, 0 = niet automatisch)', type: 'number', min: '0', value: String(a.interval), onChange: v => set({ interval: Math.max(0, parseInt(v) || 0) }) })
            ),
            Row(
              el(SelectControl, { label: 'Positie knoppen', value: a.buttonPosition, options: [
                { label: 'In het midden', value: 'center' }, { label: 'Onderaan in het midden', value: 'bottom' },
              ], onChange: v => set({ buttonPosition: v }) }),
              el(SelectControl, { label: 'Vorm knoppen', value: a.buttonShape, options: [
                { label: 'Rond (pil)', value: 'pill' }, { label: 'Rechthoek', value: 'square' },
              ], onChange: v => set({ buttonShape: v }) }),
              el(TextControl, { label: 'Donkere waas over foto\'s (0–60%)', type: 'number', min: '0', max: '60', value: String(a.overlay), onChange: v => set({ overlay: Math.min(60, Math.max(0, parseInt(v) || 0)) }) })
            )
          ),
          el(WysiwygField, { label: 'Titel over de foto\'s (optioneel)', value: a.heading, onChange: v => set({ heading: v }) }),
          el(FormField, null, el(TextControl, { label: 'Ondertitel (optioneel)', value: a.subtext, onChange: v => set({ subtext: v }) })),
          el(ButtonFields, { title: 'Knop 1', text: a.button1Text, action: a.button1Action, url: a.button1Url,
            onText: v => set({ button1Text: v }), onAction: v => set({ button1Action: v }), onUrl: v => set({ button1Url: v }) }),
          el(ButtonFields, { title: 'Knop 2', text: a.button2Text, action: a.button2Action, url: a.button2Url,
            onText: v => set({ button2Text: v }), onAction: v => set({ button2Action: v }), onUrl: v => set({ button2Url: v }) })
        )
      ),
    save: () => null
  });

  // Intro (short introduction: script title, photo, text, quote, signature)
  registerBlockType('sg/intro', {
    title: 'Introductie', icon: 'id-alt', category: 'theme',
    description: 'Korte introductie met handgeschreven titel, foto en tekst. Alles is aan te passen: teksten, lettertypes, kleuren, fotovorm.',
    attributes: blockAttributes['sg/intro'],
    edit: ({ attributes: a, setAttributes: set }) => {
      const textPanel = (title, key) => el(QuotePanel, {
        title,
        fontFamily: a[`${key}FontFamily`], fontSize: a[`${key}FontSize`], color: a[`${key}Color`],
        onChangeFontFamily: v => set({ [`${key}FontFamily`]: v }),
        onChangeFontSize: v => set({ [`${key}FontSize`]: v }),
        onChangeColor: v => set({ [`${key}Color`]: v }),
      });
      return el('div', null,
        el(ColorsPanel, { colors: [
          { label: 'Achtergrond', value: a.backgroundColor, onChange: v => set({ backgroundColor: v }) },
          { label: 'Tekst', value: a.textColor, onChange: v => set({ textColor: v }) },
          { label: 'Accent (lijntjes, quote)', value: a.accentColor, onChange: v => set({ accentColor: v }) },
          { label: 'Titel (leeg = tekstkleur)', value: a.titleColor, onChange: v => set({ titleColor: v }) },
        ] }),
        el(TypographyPanel, {
          fontFamily: a.fontFamily, fontSize: a.fontSize,
          onChangeFontFamily: v => set({ fontFamily: v }), onChangeFontSize: v => set({ fontSize: v }),
        }),
        textPanel('Lettertype ondertitel', 'subtitle'),
        textPanel('Lettertype tekst', 'body'),
        textPanel('Lettertype quote', 'quote'),
        textPanel('Lettertype ondertekening', 'signature'),
        el(BlockEditorForm, { title: 'Introductie' },
          el(WysiwygField, { label: 'Titel (handgeschreven)', value: a.title, onChange: v => set({ title: v }) }),
          el(FormField, null,
            Row(
              el(TextControl, { label: 'Titel schuin (graden, -15 t/m 15)', type: 'number', min: '-15', max: '15', value: String(a.titleRotation), onChange: v => set({ titleRotation: Math.max(-15, Math.min(15, parseInt(v) || 0)) }) }),
              el(SelectControl, { label: 'Tekst uitlijnen', value: a.textAlign, options: [
                { label: 'Links', value: 'left' }, { label: 'Midden', value: 'center' }, { label: 'Uitgevuld', value: 'justify' },
              ], onChange: v => set({ textAlign: v }) }),
              el(TextControl, { label: 'Anker (voor links als /#over)', value: a.anchorId, onChange: v => set({ anchorId: v }) })
            )
          ),
          el(FormField, null, el(TextareaControl, { label: 'Ondertitel (hoofdletters, een regel per regel)', value: a.subtitle, onChange: v => set({ subtitle: v }) })),
          el(WysiwygField, { label: 'Tekst', value: a.body, onChange: v => set({ body: v }) }),
          el(FormField, null,
            el(TextareaControl, { label: 'Quote (optioneel)', value: a.quote, onChange: v => set({ quote: v }) }),
            el(TextControl, { label: 'Ondertekening (optioneel)', value: a.signature, onChange: v => set({ signature: v }) })
          ),
          el(ButtonFields, { title: 'Knop', text: a.buttonText, action: a.buttonAction, url: a.buttonUrl,
            onText: v => set({ buttonText: v }), onAction: v => set({ buttonAction: v }), onUrl: v => set({ buttonUrl: v }) }),
          el(FormField, null,
            Row(
              el(SelectControl, { label: 'Foto aan de', value: a.imagePosition, options: [
                { label: 'Rechterkant', value: 'right' }, { label: 'Linkerkant', value: 'left' },
              ], onChange: v => set({ imagePosition: v }) }),
              el(SelectControl, { label: 'Vorm foto', value: a.imageShape, options: [
                { label: 'Boog', value: 'arch' }, { label: 'Rechthoek', value: 'rect' }, { label: 'Afgeronde hoeken', value: 'soft' }, { label: 'Rond', value: 'circle' },
              ], onChange: v => set({ imageShape: v }) }),
              el(TextControl, { label: 'Label op de foto (optioneel)', value: a.imageLabel, onChange: v => set({ imageLabel: v }) })
            ),
            el(ToggleControl, {
              label: 'Animatie: foto en tekst schuiven in beeld bij het scrollen',
              checked: a.animate !== false,
              onChange: v => set({ animate: v }),
            }),
            Row(
              el(ImageSelect, { label: 'Foto', value: { id: a.imageId, url: a.imageUrl }, onChange: m => set({ imageId: m.id, imageUrl: m.url }) }),
              el('div', null,
                el(ImageSelect, { label: 'Tweede foto, overlappend (optioneel)', value: { id: a.image2Id, url: a.image2Url }, onChange: m => set({ image2Id: m.id, image2Url: m.url }) }),
                a.image2Id && el(Button, { isDestructive: true, variant: 'link', onClick: () => set({ image2Id: undefined, image2Url: undefined }) }, 'Tweede foto weghalen')
              )
            )
          ),
          el(FormField, null,
            Row(
              el(SelectControl, { label: 'Achtergrond-effect', value: a.backgroundEffect, options: [
                { label: 'Bladschaduw (natuurlijk reliëf)', value: 'leaves' }, { label: 'Eigen afbeelding', value: 'image' }, { label: 'Geen', value: 'none' },
              ], onChange: v => set({ backgroundEffect: v }) }),
              el(TextControl, { label: 'Sterkte effect (%)', type: 'number', min: '0', max: '100', value: String(a.effectStrength), onChange: v => set({ effectStrength: Math.max(0, Math.min(100, parseInt(v) || 0)) }) })
            ),
            a.backgroundEffect === 'image' && el(ImageSelect, { label: 'Achtergrondafbeelding', value: { id: a.backgroundImageId, url: a.backgroundImageUrl }, onChange: m => set({ backgroundImageId: m.id, backgroundImageUrl: m.url }) })
          )
        )
      );
    },
    save: () => null
  });

  // 0. Navigation
  registerBlockType('sg/navigation', {
    title: 'Site Navigation', icon: 'menu', category: 'theme',
    description: 'The main navigation bar with logo, page links, and a call-to-action button.',
    attributes: blockAttributes['sg/navigation'],
    edit: ({ attributes, setAttributes }) => {
      const { ToggleControl } = wp.components;

      const updateItem = (index, key, val) => {
        const items = [...attributes.navItems];
        items[index] = { ...items[index], [key]: val };
        setAttributes({ navItems: items });
      };

      const removeItem = (index) => {
        const items = [...attributes.navItems];
        items.splice(index, 1);
        setAttributes({ navItems: items });
      };

      const moveItem = (index, direction) => {
        const items = [...attributes.navItems];
        const target = index + direction;
        if (target < 0 || target >= items.length) return;
        [items[index], items[target]] = [items[target], items[index]];
        setAttributes({ navItems: items });
      };

      const btnStyle = (disabled) => ({
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
        width: '26px',
        height: '26px',
        border: '1px solid #ddd',
        borderRadius: '3px',
        background: disabled ? '#f8f9f9' : '#fff',
        color: disabled ? '#ccc' : '#555',
        cursor: disabled ? 'default' : 'pointer',
        fontSize: '12px',
        lineHeight: 1,
        flexShrink: 0,
      });

      const navItemEls = attributes.navItems.map((item, i) =>
        el('div', {
            key: i,
            style: {
              display: 'grid',
              gridTemplateColumns: 'auto 1fr 1fr auto auto auto',
              gap: '8px',
              alignItems: 'center',
              padding: '10px 12px',
              background: '#f8f9f9',
              borderRadius: '4px',
              marginBottom: '6px',
              border: '1px solid #e0e0e0',
            }
          },
          // Up / Down buttons
          el('div', { style: { display: 'flex', flexDirection: 'column', gap: '3px', paddingTop: '20px' } },
            el('button', {
              type: 'button',
              style: btnStyle(i === 0),
              disabled: i === 0,
              title: 'Move up',
              onClick: () => moveItem(i, -1)
            }, '↑'),
            el('button', {
              type: 'button',
              style: btnStyle(i === attributes.navItems.length - 1),
              disabled: i === attributes.navItems.length - 1,
              title: 'Move down',
              onClick: () => moveItem(i, 1)
            }, '↓')
          ),
          el(TextControl, {
            label: 'Label',
            value: item.label,
            onChange: v => updateItem(i, 'label', v)
          }),
          el(TextControl, {
            label: 'URL',
            value: item.url,
            onChange: v => updateItem(i, 'url', v)
          }),
          el('div', { style: { paddingTop: '24px' } },
            el(ToggleControl, {
              label: 'New tab',
              checked: !!item.newTab,
              onChange: v => updateItem(i, 'newTab', v)
            })
          ),
          el('div', { style: { paddingTop: '20px' } },
            el(Button, { isDestructive: true, variant: 'link', onClick: () => removeItem(i) }, '✕')
          )
        )
      );

      return el('div', null,
        el(ColorPanel, {
          backgroundColor: attributes.backgroundColor,
          textColor: attributes.textColor,
          onChangeBackground: v => setAttributes({ backgroundColor: v }),
          onChangeText: v => setAttributes({ textColor: v }),
        }),
        el(TypographyPanel, {
          fontFamily: attributes.fontFamily,
          fontSize: attributes.fontSize,
          onChangeFontFamily: v => setAttributes({ fontFamily: v }),
          onChangeFontSize: v => setAttributes({ fontSize: v }),
        }),
        el(BlockEditorForm, { title: 'Site Navigation' },
        el('p', { style: { color: '#666', marginBottom: '16px', fontStyle: 'italic' } }, 'Configure the navigation bar: add a logo, define your pages, and set up the call-to-action button.'),

        // Logo
        el(FormField, null,
          el(ImageSelect, {
            label: 'Logo Image',
            value: { id: attributes.logoId, url: attributes.logoUrl },
            onChange: m => setAttributes({ logoId: m.id, logoUrl: m.url })
          }),
          !attributes.logoId && el('p', { style: { fontSize: '12px', color: '#888', marginTop: '8px' } }, 'No logo selected — the site name will be shown as text.')
        ),

        // Nav Items
        el(FormField, null,
          el('p', { style: { fontWeight: '600', fontSize: '12px', textTransform: 'uppercase', letterSpacing: '0.1em', color: '#555', marginBottom: '4px' } }, 'Navigation Links'),
          el('p', { style: { fontSize: '11px', color: '#999', marginBottom: '12px' } }, 'Use ↑ ↓ to reorder links.'),
          ...navItemEls,
          el(Button, {
            isSecondary: true,
            style: { marginTop: '8px' },
            onClick: () => setAttributes({ navItems: [...attributes.navItems, { label: 'Nieuwe pagina', url: '#', newTab: false }] })
          }, '+ Add page link')
        ),

        // CTA Button
        el(FormField, null,
          el('p', { style: { fontWeight: '600', fontSize: '12px', textTransform: 'uppercase', letterSpacing: '0.1em', color: '#555', marginBottom: '12px' } }, 'Call-to-Action Button'),
          el(TextControl, { label: 'Button Label', value: attributes.ctaText, onChange: v => setAttributes({ ctaText: v }) }),
          el(ToggleControl, {
            label: 'Opens booking modal (instead of a URL)',
            checked: attributes.ctaIsBooking,
            onChange: v => setAttributes({ ctaIsBooking: v })
          }),
          !attributes.ctaIsBooking && el(TextControl, {
            label: 'Button URL',
            value: attributes.ctaUrl,
            onChange: v => setAttributes({ ctaUrl: v })
          })
        )
      )
    );
    },
    save: () => null
  });


  // 1. Opening Splash

  registerBlockType('sg/opening', {
    title: 'Opening Splash', icon: 'cover-image', category: 'theme',
    description: 'Fullscreen opening visual — the eye-catcher of the page with a big headline and background image.',
    attributes: blockAttributes['sg/opening'],
    edit: ({ attributes, setAttributes }) => {
      return el('div', null,
        el(ColorPanel, {
          backgroundColor: attributes.backgroundColor,
          textColor: attributes.textColor,
          onChangeBackground: v => setAttributes({ backgroundColor: v }),
          onChangeText: v => setAttributes({ textColor: v }),
        }),
        el(TypographyPanel, {
          fontFamily: attributes.fontFamily,
          fontSize: attributes.fontSize,
          onChangeFontFamily: v => setAttributes({ fontFamily: v }),
          onChangeFontSize: v => setAttributes({ fontSize: v }),
        }),
        el(BlockEditorForm, { title: 'Opening Splash — Fullscreen Hero' },
        el('p', { style: { color: '#666', marginBottom: '16px', fontStyle: 'italic' } }, 'This is the fullscreen opening visual at the top of the page. Choose a striking image and a powerful headline.'),
        el(WysiwygField, { label: 'Headline', value: attributes.heading, onChange: v => setAttributes({ heading: v }) }),
        el(WysiwygField, { label: 'Subtext', value: attributes.subtext, onChange: v => setAttributes({ subtext: v }) }),
        el(FormField, null, el(TextControl, { label: 'Button Text', value: attributes.buttonText, onChange: v => setAttributes({ buttonText: v }) })),
        el(FormField, null, el(ImageSelect, { label: 'Background Image', value: { id: attributes.imageId, url: attributes.imageUrl }, onChange: m => setAttributes({ imageId: m.id, imageUrl: m.url }) })),
        attributes.imageUrl && el(FormField, null,
          el(FocalPointPicker, {
            label: 'Focuspunt (welk deel van de foto altijd zichtbaar blijft)',
            url: attributes.imageUrl,
            value: attributes.focalPoint || { x: 0.5, y: 0.5 },
            onChange: v => setAttributes({ focalPoint: v }),
          }),
          el(ToggleControl, {
            label: 'Apart focuspunt voor mobiel',
            help: 'Telefoons snijden de foto aan de zijkanten af. Kies hier een ander punt als het onderwerp op mobiel buiten beeld valt.',
            checked: !!attributes.focalPointMobile,
            onChange: on => setAttributes({ focalPointMobile: on ? (attributes.focalPoint || { x: 0.5, y: 0.5 }) : undefined }),
          }),
          attributes.focalPointMobile && el(FocalPointPicker, {
            label: 'Focuspunt mobiel',
            url: attributes.imageUrl,
            value: attributes.focalPointMobile,
            onChange: v => setAttributes({ focalPointMobile: v }),
          })
        )
      )
    );
    },
    save: () => null
  });

  // 2. About
  registerBlockType('sg/about', {
    title: 'About', icon: 'admin-users', category: 'theme',
    attributes: blockAttributes['sg/about'],
    edit: ({ attributes, setAttributes }) => {
      return el('div', null,
        el(ColorPanel, {
          backgroundColor: attributes.backgroundColor,
          textColor: attributes.textColor,
          onChangeBackground: v => setAttributes({ backgroundColor: v }),
          onChangeText: v => setAttributes({ textColor: v }),
        }),
        el(TypographyPanel, {
          fontFamily: attributes.fontFamily,
          fontSize: attributes.fontSize,
          onChangeFontFamily: v => setAttributes({ fontFamily: v }),
          onChangeFontSize: v => setAttributes({ fontSize: v }),
        }),
        el(QuotePanel, {
          title: 'Quote',
          fontFamily: attributes.signatureFontFamily,
          fontSize: attributes.signatureFontSize,
          color: attributes.signatureColor,
          onChangeFontFamily: v => setAttributes({ signatureFontFamily: v }),
          onChangeFontSize: v => setAttributes({ signatureFontSize: v }),
          onChangeColor: v => setAttributes({ signatureColor: v }),
        }),
        el(BlockEditorForm, { title: 'About Section' },
        el(FormField, null, el(TextControl, { label: 'Eyebrow', value: attributes.eyebrow, onChange: v => setAttributes({ eyebrow: v }) })),
        el(WysiwygField, { label: 'Heading', value: attributes.heading, onChange: v => setAttributes({ heading: v }) }),
        el(WysiwygField, { label: 'Content', value: attributes.content, onChange: v => setAttributes({ content: v }) }),
        el(FormField, null, el(TextControl, { label: 'Quote', value: attributes.signature, onChange: v => setAttributes({ signature: v }) })),
        el(FormField, null, el(ImageSelect, { label: 'Portrait Image', value: { id: attributes.imageId, url: attributes.imageUrl }, onChange: m => setAttributes({ imageId: m.id, imageUrl: m.url }) }))
      )
    );
    },
    save: () => null
  });

  // 3. Portfolio
  registerBlockType('sg/portfolio', {
    title: 'Portfolio Grid', icon: 'format-gallery', category: 'theme',
    attributes: blockAttributes['sg/portfolio'],
    edit: ({ attributes, setAttributes }) => {
      const count = Math.min(Math.max(parseInt(attributes.numberOfImages) || 1, 1), 12);

      const updateImage = (index, media) => {
        const newImages = [...attributes.images];
        newImages[index] = { id: media.id, url: media.url };
        setAttributes({ images: newImages });
      };

      const imageSelectors = [];
      for (let i = 0; i < count; i++) {
        imageSelectors.push(el(ImageSelect, { key: i, label: `Image ${i + 1}`, value: attributes.images[i], onChange: m => updateImage(i, m) }));
      }

      return el('div', null,
        el(ColorPanel, {
          backgroundColor: attributes.backgroundColor,
          textColor: attributes.textColor,
          onChangeBackground: v => setAttributes({ backgroundColor: v }),
          onChangeText: v => setAttributes({ textColor: v }),
        }),
        el(TypographyPanel, {
          fontFamily: attributes.fontFamily,
          fontSize: attributes.fontSize,
          onChangeFontFamily: v => setAttributes({ fontFamily: v }),
          onChangeFontSize: v => setAttributes({ fontSize: v }),
        }),
        el(QuotePanel, {
          fontFamily: attributes.quoteFontFamily,
          fontSize: attributes.quoteFontSize,
          color: attributes.quoteColor,
          onChangeFontFamily: v => setAttributes({ quoteFontFamily: v }),
          onChangeFontSize: v => setAttributes({ quoteFontSize: v }),
          onChangeColor: v => setAttributes({ quoteColor: v }),
        }),
        el(BlockEditorForm, { title: 'Portfolio Grid' },
        el(FormField, null, el(TextControl, { label: 'Eyebrow', value: attributes.eyebrow, onChange: v => setAttributes({ eyebrow: v }) })),
        el(WysiwygField, { label: 'Heading', value: attributes.heading, onChange: v => setAttributes({ heading: v }) }),
        el(FormField, null, el(TextControl, { label: 'Quote (onder de grid, laat leeg om te verbergen)', value: attributes.quote, onChange: v => setAttributes({ quote: v }) })),
        el(FormField, null, el(TextControl, { label: 'Button Text', value: attributes.buttonText, onChange: v => setAttributes({ buttonText: v }) })),
        el(FormField, null, el(TextControl, { label: 'Button URL', value: attributes.buttonUrl, onChange: v => setAttributes({ buttonUrl: v }) })),
        el(FormField, null,
          el(TextControl, {
            label: 'Number of images',
            type: 'number',
            value: String(attributes.numberOfImages),
            min: '1',
            max: '12',
            help: 'Between 1 and 12. The image slots below update immediately.',
            onChange: v => {
              const n = Math.min(Math.max(parseInt(v) || 1, 1), 12);
              setAttributes({ numberOfImages: n });
            }
          })
        ),
        el(FormField, null,
          el('p', { style: { fontWeight: 'bold', margin: '0 0 16px 0' } }, `Grid Images (${count})`),
          el('div', { style: { display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '16px' } }, ...imageSelectors)
        )
      )
    );
    },
    save: () => null
  });

  // 3b. Portfolio Full (dedicated portfolio page block)
  registerBlockType('sg/portfolio-full', {
    title: 'Portfolio overzicht', icon: 'images-alt2', category: 'theme',
    description: 'Portfoliopagina met categorieën, een fotomuur zonder gaten en vergroten bij klikken.',
    attributes: blockAttributes['sg/portfolio-full'],
    edit: ({ attributes, setAttributes }) => {
      const shoots = attributes.shoots || [];
      const [dragOver, setDragOver] = useState(null); // index being dragged over

      // ── Shoot helpers ────────────────────────────────────────────────────────
      const addShoot = () =>
        setAttributes({ shoots: [...shoots, { name: 'Nieuwe categorie', images: [] }] });

      const removeShoot = (si) => {
        const next = [...shoots]; next.splice(si, 1);
        setAttributes({ shoots: next });
      };

      const updateShoot = (si, patch) => {
        const next = shoots.map((s, i) => i === si ? { ...s, ...patch } : s);
        setAttributes({ shoots: next });
      };

      const moveShoot = (si, dir) => {
        const next = [...shoots];
        const target = si + dir;
        if (target < 0 || target >= next.length) return;
        [next[si], next[target]] = [next[target], next[si]];
        setAttributes({ shoots: next });
      };

      const addImageToShoot = (si) => {
        const next = shoots.map((s, i) =>
          i === si ? { ...s, images: [...(s.images || []), { id: null, url: '', showOnAll: true }] } : s
        );
        setAttributes({ shoots: next });
      };

      const updateShootImage = (si, ii, media) => {
        const next = shoots.map((s, i) => {
          if (i !== si) return s;
          const imgs = [...(s.images || [])];
          // Preserve existing fields (like showOnAll) when swapping the image
          imgs[ii] = { ...imgs[ii], id: media.id, url: media.url };
          return { ...s, images: imgs };
        });
        setAttributes({ shoots: next });
      };

      const updateImageField = (si, ii, patch) => {
        const next = shoots.map((s, i) => {
          if (i !== si) return s;
          const imgs = [...(s.images || [])];
          imgs[ii] = { ...imgs[ii], ...patch };
          return { ...s, images: imgs };
        });
        setAttributes({ shoots: next });
      };

      const removeShootImage = (si, ii) => {
        const next = shoots.map((s, i) => {
          if (i !== si) return s;
          const imgs = [...(s.images || [])]; imgs.splice(ii, 1);
          return { ...s, images: imgs };
        });
        setAttributes({ shoots: next });
      };

      // ── Drag helpers ─────────────────────────────────────────────────────────
      let dragSrc = null;
      const onDragStart = (si) => { dragSrc = si; };
      const onDragEnter = (si) => setDragOver(si);
      const onDragEnd   = ()   => { dragSrc = null; setDragOver(null); };
      const onDrop      = (si) => {
        if (dragSrc === null || dragSrc === si) return;
        const next = [...shoots];
        const [moved] = next.splice(dragSrc, 1);
        next.splice(si, 0, moved);
        setAttributes({ shoots: next });
        dragSrc = null; setDragOver(null);
      };

      // ── Shoot UI ─────────────────────────────────────────────────────────────
      const shootEls = shoots.map((shoot, si) => {
        const isDragTarget = dragOver === si;
        const imgEls = (shoot.images || []).map((img, ii) => {
          const onAll = img.showOnAll !== false;
          return el('div', { key: ii, style: { position: 'relative' } },
            el(ImageSelect, {
              label: `Foto ${ii + 1}`,
              value: img,
              onChange: m => updateShootImage(si, ii, m),
            }),
            // ── Show-on-All star toggle ──
            el('button', {
              type: 'button',
              title: onAll ? 'Zichtbaar op "Alles" — klik om te verbergen' : 'Verborgen op "Alles" — klik om te tonen',
              onClick: () => updateImageField(si, ii, { showOnAll: !onAll }),
              style: {
                display: 'flex', alignItems: 'center', gap: '5px',
                marginTop: '4px', padding: '4px 8px',
                background: onAll ? '#fff8e1' : '#f5f5f5',
                border: `1px solid ${onAll ? '#f0c000' : '#ddd'}`,
                borderRadius: '4px', cursor: 'pointer', width: '100%',
                fontSize: '11px', color: onAll ? '#7a5900' : '#999',
                fontWeight: onAll ? '600' : '400',
              }
            },
              el('span', { style: { fontSize: '14px' } }, onAll ? '★' : '☆'),
              onAll ? 'Zichtbaar op Alles' : 'Alleen in categorie'
            ),
            el(Button, {
              isDestructive: true, variant: 'link',
              style: { fontSize: '11px', marginTop: '2px', paddingLeft: 0 },
              onClick: () => removeShootImage(si, ii),
            }, '✕ Verwijder foto')
          );
        });

        return el('div', {
          key: si,
          draggable: true,
          onDragStart: () => onDragStart(si),
          onDragEnter: (e) => { e.preventDefault(); onDragEnter(si); },
          onDragOver:  (e) => e.preventDefault(),
          onDrop:      (e) => { e.preventDefault(); onDrop(si); },
          onDragEnd:   onDragEnd,
          style: {
            border: isDragTarget ? '2px dashed #1e1e1e' : '1px solid #ddd',
            borderRadius: '6px', marginBottom: '12px', overflow: 'hidden',
            opacity: dragOver !== null && dragOver !== si && dragSrc === si ? 0.4 : 1,
            transition: 'border 0.15s, opacity 0.15s',
          }
        },
          // ── Header row ──
          el('div', { style: {
            display: 'flex', alignItems: 'center', gap: '8px',
            padding: '10px 14px', background: '#f0f0f0', borderBottom: '1px solid #ddd',
          }},
            // Drag handle
            el('span', {
              title: 'Slepen om te herordenen',
              style: { cursor: 'grab', color: '#999', fontSize: '18px', lineHeight: 1, userSelect: 'none' }
            }, '⠿'),

            // Up / Down arrows
            el('div', { style: { display: 'flex', flexDirection: 'column', gap: '2px' } },
              el('button', {
                type: 'button', title: 'Omhoog', disabled: si === 0,
                onClick: () => moveShoot(si, -1),
                style: { background: 'none', border: '1px solid #ccc', borderRadius: '3px',
                  width: '20px', height: '20px', cursor: si === 0 ? 'default' : 'pointer',
                  color: si === 0 ? '#ccc' : '#555', fontSize: '10px', lineHeight: 1, padding: 0 }
              }, '↑'),
              el('button', {
                type: 'button', title: 'Omlaag', disabled: si === shoots.length - 1,
                onClick: () => moveShoot(si, 1),
                style: { background: 'none', border: '1px solid #ccc', borderRadius: '3px',
                  width: '20px', height: '20px', cursor: si === shoots.length - 1 ? 'default' : 'pointer',
                  color: si === shoots.length - 1 ? '#ccc' : '#555', fontSize: '10px', lineHeight: 1, padding: 0 }
              }, '↓')
            ),

            // Name
            el('div', { style: { flex: 1 } },
              el(TextControl, {
                label: 'Categorienaam',
                value: shoot.name,
                onChange: v => updateShoot(si, { name: v }),
              })
            ),

            // Delete
            el(Button, {
              isDestructive: true, variant: 'secondary',
              style: { flexShrink: 0, marginTop: '24px' },
              onClick: () => removeShoot(si),
            }, '✕')
          ),

          // ── Images ──
          el('div', { style: { padding: '14px' } },
            el('div', { style: { maxWidth: '180px', marginBottom: '14px' } },
              el(ImageSelect, {
                label: 'Omslagfoto categorie (leeg = eerste foto)',
                value: shoot.cover || {},
                onChange: m => updateShoot(si, { cover: m && m.id ? { id: m.id, url: m.url } : null }),
              }),
              shoot.cover && shoot.cover.id ? el(Button, {
                isDestructive: true, variant: 'link',
                style: { fontSize: '11px', paddingLeft: 0 },
                onClick: () => updateShoot(si, { cover: null }),
              }, '✕ Omslag verwijderen') : null
            ),
            imgEls.length === 0
              ? el('p', { style: { color: '#999', fontSize: '12px', margin: '0 0 12px' } }, 'Nog geen foto\'s. Voeg er een toe.')
              : el('div', {
                  style: { display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '16px', marginBottom: '12px' }
                }, ...imgEls),
            el(Button, { isSecondary: true, onClick: () => addImageToShoot(si) }, '+ Foto toevoegen')
          )
        );
      });

      return el('div', null,
        el(ColorsPanel, { colors: [
          { label: 'Achtergrond', value: attributes.backgroundColor, onChange: v => setAttributes({ backgroundColor: v }) },
          { label: 'Tekst', value: attributes.textColor, onChange: v => setAttributes({ textColor: v }) },
          { label: 'Accent (actieve categorie)', value: attributes.accentColor, onChange: v => setAttributes({ accentColor: v }) },
          { label: 'Vlak achter foto’s', value: attributes.cardColor, onChange: v => setAttributes({ cardColor: v }) },
        ] }),
        el(TypographyPanel, {
          fontFamily: attributes.fontFamily,
          fontSize: attributes.fontSize,
          onChangeFontFamily: v => setAttributes({ fontFamily: v }),
          onChangeFontSize: v => setAttributes({ fontSize: v }),
        }),
        el(BlockEditorForm, { title: 'Portfolio overzicht' },
          el('p', { style: { color: '#666', marginBottom: '16px', fontStyle: 'italic' } },
            "Elke categorie krijgt een foto als knop. Klik per foto op de ster (★) om te kiezen welke foto's onder 'Alles' verschijnen. Bezoekers kunnen elke foto groot openen."
          ),

          el(FormField, null,
            el(TextControl, { label: 'Kleine tekst boven de titel', value: attributes.eyebrow, onChange: v => setAttributes({ eyebrow: v }) }),
            el(TextareaControl, { label: 'Introtekst onder de titel', value: attributes.intro, onChange: v => setAttributes({ intro: v }) }),
            Row(
              el(TextControl, {
                label: 'Naam van "Alles"',
                value: attributes.allLabel,
                onChange: v => setAttributes({ allLabel: v }),
              }),
              el(SelectControl, {
                label: 'Kolommen (desktop)',
                value: String(attributes.columns ?? 3),
                options: [{ label: '2', value: '2' }, { label: '3', value: '3' }, { label: '4', value: '4' }],
                onChange: v => setAttributes({ columns: parseInt(v, 10) }),
              }),
              el(SelectControl, {
                label: 'Vorm categoriefoto’s',
                value: attributes.categoryShape,
                options: [
                  { label: 'Vierkant', value: 'square' },
                  { label: 'Rechthoek (staand)', value: 'portrait' },
                  { label: 'Boog', value: 'arch' },
                ],
                onChange: v => setAttributes({ categoryShape: v }),
              }),
            ),
            el(TextControl, {
              label: 'Foto’s per categorie op "Alles" (als er geen ★ is gekozen)',
              type: 'number', min: '1',
              value: String(attributes.allPageMax ?? 4),
              onChange: v => setAttributes({ allPageMax: Math.max(1, parseInt(v) || 4) }),
            }),
            el(ToggleControl, {
              label: 'Bladerschaduw op de achtergrond',
              checked: attributes.showLeaves !== false,
              onChange: v => setAttributes({ showLeaves: v }),
            }),
          ),
          el(WysiwygField, { label: 'Koptekst', value: attributes.heading, onChange: v => setAttributes({ heading: v }) }),
          el(FormField, null,
            el(TextControl, { label: 'Afsluitende tekst', value: attributes.ctaText, onChange: v => setAttributes({ ctaText: v }) }),
            el(TextControl, { label: 'Knoptekst (opent het boekingsformulier, leeg = geen knop)', value: attributes.ctaButtonText, onChange: v => setAttributes({ ctaButtonText: v }) })
          ),

          el('div', { style: { marginTop: '8px' } },
            el('div', {
              style: {
                display: 'flex', justifyContent: 'space-between', alignItems: 'center',
                marginBottom: '12px', paddingBottom: '8px', borderBottom: '1px solid #eee',
              }
            },
              el('div', null,
                el('p', {
                  style: { fontWeight: '600', fontSize: '12px', textTransform: 'uppercase', letterSpacing: '0.1em', color: '#333', margin: 0 }
                }, "Categorieën & foto's"),
                el('p', { style: { fontSize: '11px', color: '#999', margin: '4px 0 0' } },
                  shoots.length === 0
                    ? "Nog geen categorieën. Voeg er een toe om te beginnen."
                    : `${shoots.length} ${shoots.length === 1 ? 'categorie' : 'categorieën'} · ${shoots.reduce((n, s) => n + (s.images || []).length, 0)} foto's`
                )
              ),
              el(Button, { isPrimary: true, onClick: addShoot }, '+ Categorie toevoegen')
            ),
            ...shootEls
          )
        )
      );
    },
    save: () => null
  });

  // 3b. Portfolio — Print Stack (redesign of Portfolio — Volledig overzicht:
  //     a fanned stack of a few prints per shoot, chosen from a contents-style
  //     index instead of filter pills + a masonry grid)
  registerBlockType('sg/portfolio-stack', {
    title: 'Portfolio stapel', icon: 'format-gallery', category: 'theme',
    description: 'Elke sessie als een stapel foto-afdrukken; kies een sessie uit de lijst om de stapel te wisselen.',
    attributes: blockAttributes['sg/portfolio-stack'],
    edit: ({ attributes, setAttributes }) => {
      const shoots = attributes.shoots || [];

      const addShoot = () =>
        setAttributes({ shoots: [...shoots, { name: 'Nieuwe sessie', images: [] }] });

      const removeShoot = (si) => {
        const next = [...shoots]; next.splice(si, 1);
        setAttributes({ shoots: next });
      };

      const updateShoot = (si, patch) => {
        const next = shoots.map((s, i) => i === si ? { ...s, ...patch } : s);
        setAttributes({ shoots: next });
      };

      const moveShoot = (si, dir) => {
        const next = [...shoots];
        const target = si + dir;
        if (target < 0 || target >= next.length) return;
        [next[si], next[target]] = [next[target], next[si]];
        setAttributes({ shoots: next });
      };

      const addImageToShoot = (si) => {
        const next = shoots.map((s, i) =>
          i === si ? { ...s, images: [...(s.images || []), { id: null, url: '' }] } : s
        );
        setAttributes({ shoots: next });
      };

      const updateShootImage = (si, ii, media) => {
        const next = shoots.map((s, i) => {
          if (i !== si) return s;
          const imgs = [...(s.images || [])];
          imgs[ii] = { ...imgs[ii], id: media.id, url: media.url };
          return { ...s, images: imgs };
        });
        setAttributes({ shoots: next });
      };

      const removeShootImage = (si, ii) => {
        const next = shoots.map((s, i) => {
          if (i !== si) return s;
          const imgs = [...(s.images || [])]; imgs.splice(ii, 1);
          return { ...s, images: imgs };
        });
        setAttributes({ shoots: next });
      };

      const shootEls = shoots.map((shoot, si) => {
        const imgEls = (shoot.images || []).map((img, ii) =>
          el('div', { key: ii, style: { position: 'relative' } },
            el(ImageSelect, {
              label: `Foto ${ii + 1}`,
              value: img,
              onChange: m => updateShootImage(si, ii, m),
            }),
            el(Button, {
              isDestructive: true, variant: 'link',
              style: { fontSize: '11px', marginTop: '2px', paddingLeft: 0 },
              onClick: () => removeShootImage(si, ii),
            }, '✕ Verwijder foto')
          )
        );

        return el('div', {
          key: si,
          style: { border: '1px solid #ddd', borderRadius: '6px', marginBottom: '12px', overflow: 'hidden' }
        },
          el('div', { style: {
            display: 'flex', alignItems: 'center', gap: '8px',
            padding: '10px 14px', background: '#f0f0f0', borderBottom: '1px solid #ddd',
          }},
            el('div', { style: { display: 'flex', flexDirection: 'column', gap: '2px' } },
              el('button', {
                type: 'button', title: 'Omhoog', disabled: si === 0,
                onClick: () => moveShoot(si, -1),
                style: { background: 'none', border: '1px solid #ccc', borderRadius: '3px',
                  width: '20px', height: '20px', cursor: si === 0 ? 'default' : 'pointer',
                  color: si === 0 ? '#ccc' : '#555', fontSize: '10px', lineHeight: 1, padding: 0 }
              }, '↑'),
              el('button', {
                type: 'button', title: 'Omlaag', disabled: si === shoots.length - 1,
                onClick: () => moveShoot(si, 1),
                style: { background: 'none', border: '1px solid #ccc', borderRadius: '3px',
                  width: '20px', height: '20px', cursor: si === shoots.length - 1 ? 'default' : 'pointer',
                  color: si === shoots.length - 1 ? '#ccc' : '#555', fontSize: '10px', lineHeight: 1, padding: 0 }
              }, '↓')
            ),
            el('div', { style: { flex: 1 } },
              el(TextControl, {
                label: 'Sessienaam',
                value: shoot.name,
                onChange: v => updateShoot(si, { name: v }),
              })
            ),
            el(Button, {
              isDestructive: true, variant: 'secondary',
              style: { flexShrink: 0, marginTop: '24px' },
              onClick: () => removeShoot(si),
            }, '✕')
          ),
          el('div', { style: { padding: '14px' } },
            imgEls.length === 0
              ? el('p', { style: { color: '#999', fontSize: '12px', margin: '0 0 12px' } }, 'Nog geen foto\'s. Voeg er een toe.')
              : el('div', {
                  style: { display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '16px', marginBottom: '12px' }
                }, ...imgEls),
            el(Button, { isSecondary: true, onClick: () => addImageToShoot(si) }, '+ Foto toevoegen')
          )
        );
      });

      return el('div', null,
        el(ColorPanel, {
          backgroundColor: attributes.backgroundColor,
          textColor: attributes.textColor,
          onChangeBackground: v => setAttributes({ backgroundColor: v }),
          onChangeText: v => setAttributes({ textColor: v }),
        }),
        el(TypographyPanel, {
          fontFamily: attributes.fontFamily,
          fontSize: attributes.fontSize,
          onChangeFontFamily: v => setAttributes({ fontFamily: v }),
          onChangeFontSize: v => setAttributes({ fontSize: v }),
        }),
        el(BlockEditorForm, { title: 'Portfolio stapel' },
          el('p', { style: { color: '#666', marginBottom: '16px', fontStyle: 'italic' } },
            'Elke sessie toont een gefotografeerde stapel van de eerste paar foto\'s. De lijst links werkt als de "tab" om tussen sessies te wisselen.'
          ),
          el(FormField, null,
            el(TextControl, { label: 'Koptekst', value: attributes.heading, onChange: v => setAttributes({ heading: v }) }),
            el(TextareaControl, { label: 'Introtekst', value: attributes.intro, onChange: v => setAttributes({ intro: v }) }),
            el(TextControl, {
              label: 'Max. foto\'s per stapel',
              type: 'number', min: '1', max: '3',
              value: String(attributes.maxPreview ?? 3),
              onChange: v => setAttributes({ maxPreview: Math.max(1, Math.min(3, parseInt(v) || 3)) }),
              help: 'Maximaal 3 — meer foto\'s laten de stapel er rommelig uitzien.',
            }),
          ),
          el('div', { style: { marginTop: '8px' } },
            el('div', {
              style: {
                display: 'flex', justifyContent: 'space-between', alignItems: 'center',
                marginBottom: '12px', paddingBottom: '8px', borderBottom: '1px solid #eee',
              }
            },
              el('div', null,
                el('p', {
                  style: { fontWeight: '600', fontSize: '12px', textTransform: 'uppercase', letterSpacing: '0.1em', color: '#333', margin: 0 }
                }, 'Sessies & foto\'s'),
                el('p', { style: { fontSize: '11px', color: '#999', margin: '4px 0 0' } },
                  shoots.length === 0
                    ? 'Nog geen sessies. Voeg er een toe om te beginnen.'
                    : `${shoots.length} ${shoots.length === 1 ? 'sessie' : 'sessies'}`
                )
              ),
              el(Button, { isPrimary: true, onClick: addShoot }, '+ Sessie toevoegen')
            ),
            ...shootEls
          )
        )
      );
    },
    save: () => null
  });


  // 4. Testimonials
  registerBlockType('sg/testimonials', {
    title: 'Testimonials', icon: 'testimonial', category: 'theme',
    attributes: blockAttributes['sg/testimonials'],
    edit: ({ attributes, setAttributes }) => {
      return el('div', null,
        el(ColorPanel, {
          backgroundColor: attributes.backgroundColor,
          textColor: attributes.textColor,
          onChangeBackground: v => setAttributes({ backgroundColor: v }),
          onChangeText: v => setAttributes({ textColor: v }),
        }),
        el(TypographyPanel, {
          fontFamily: attributes.fontFamily,
          fontSize: attributes.fontSize,
          onChangeFontFamily: v => setAttributes({ fontFamily: v }),
          onChangeFontSize: v => setAttributes({ fontSize: v }),
        }),
        el(BlockEditorForm, { title: 'Testimonials' },
        el('p', { style: { color: '#666', marginBottom: '20px' } }, 'Testimonials are automatically loaded from the Testimonials post type.'),
        el(FormField, null, el(TextControl, { label: 'Eyebrow', value: attributes.eyebrow, onChange: v => setAttributes({ eyebrow: v }) })),
        el(WysiwygField, { label: 'Heading', value: attributes.heading, onChange: v => setAttributes({ heading: v }) })
      )
    );
    },
    save: () => null
  });

  // 4b. Client Reviews (inline — no CPT needed)
  registerBlockType('sg/client-reviews', {
    title: 'Reviews', icon: 'format-chat', category: 'theme',
    description: 'Toon klantreviews rechtstreeks in het blok — geen apart berichttype nodig.',
    attributes: blockAttributes['sg/client-reviews'],
    edit: ({ attributes, setAttributes }) => {
      const reviews = attributes.reviews || [];

      const updateReview = (index, key, val) => {
        const next = [...reviews];
        next[index] = { ...next[index], [key]: val };
        setAttributes({ reviews: next });
      };

      const removeReview = (index) => {
        const next = [...reviews];
        next.splice(index, 1);
        setAttributes({ reviews: next });
      };

      const addReview = () => {
        setAttributes({ reviews: [...reviews, { quote: '', name: '', tag: '', stars: 5 }] });
      };

      const starOptions = [
        { label: '★★★★★ (5)', value: 5 },
        { label: '★★★★☆ (4)', value: 4 },
        { label: '★★★☆☆ (3)', value: 3 },
      ];

      const reviewEls = reviews.map((review, i) =>
        el('div', {
          key: i,
          style: {
            marginBottom: '12px', background: '#f8f9f9',
            padding: '16px', borderRadius: '6px', border: '1px solid #ddd'
          }
        },
          el('div', { style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '12px' } },
            el('strong', { style: { fontSize: '13px', color: '#333' } }, `Review ${i + 1}`),
            el(Button, { isDestructive: true, variant: 'link', onClick: () => removeReview(i) }, '✕ Verwijder')
          ),
          el(WysiwygField, {
            label: 'Citaat',
            value: review.quote,
            onChange: v => updateReview(i, 'quote', v),
            placeholder: 'Wat zei de klant...',
          }),
          el('div', { style: { display: 'grid', gridTemplateColumns: '1fr 1fr 1fr', gap: '10px', marginTop: '4px' } },
            el(TextControl, { label: 'Naam klant', value: review.name, onChange: v => updateReview(i, 'name', v), placeholder: 'Lisa & Tom' }),
            el(TextControl, { label: 'Shoot type (tag)', value: review.tag, onChange: v => updateReview(i, 'tag', v), placeholder: 'Newborn shoot' }),
            el('div', null,
              el('p', { style: { margin: '0 0 6px 0', fontSize: '11px', fontWeight: '600', textTransform: 'uppercase', color: '#555' } }, 'Sterren'),
              el('div', { style: { display: 'flex', gap: '6px' } },
                starOptions.map(opt =>
                  el('button', {
                    key: opt.value,
                    type: 'button',
                    onClick: () => updateReview(i, 'stars', opt.value),
                    style: {
                      padding: '4px 10px', fontSize: '12px', borderRadius: '4px', cursor: 'pointer',
                      border: `1px solid ${(review.stars || 5) === opt.value ? '#c97044' : '#ddd'}`,
                      background: (review.stars || 5) === opt.value ? '#fef4ee' : '#fff',
                      color: (review.stars || 5) === opt.value ? '#c97044' : '#888',
                      fontWeight: (review.stars || 5) === opt.value ? '600' : '400',
                    }
                  }, opt.label)
                )
              )
            )
          )
        )
      );

      const set = setAttributes, a = attributes;
      const textPanel = (title, key) => el(QuotePanel, {
        title, fontFamily: a[`${key}FontFamily`], fontSize: a[`${key}FontSize`], color: a[`${key}Color`],
        onChangeFontFamily: v => set({ [`${key}FontFamily`]: v }), onChangeFontSize: v => set({ [`${key}FontSize`]: v }), onChangeColor: v => set({ [`${key}Color`]: v }),
      });
      return el('div', null,
        el(ColorsPanel, { colors: [
          { label: 'Achtergrond', value: a.backgroundColor, onChange: v => set({ backgroundColor: v }) },
          { label: 'Tekst', value: a.textColor, onChange: v => set({ textColor: v }) },
          { label: 'Kaart', value: a.cardColor, onChange: v => set({ cardColor: v }) },
          { label: 'Sterren', value: a.starColor, onChange: v => set({ starColor: v }) },
        ] }),
        el(TypographyPanel, {
          fontFamily: attributes.fontFamily,
          fontSize: attributes.fontSize,
          onChangeFontFamily: v => setAttributes({ fontFamily: v }),
          onChangeFontSize: v => setAttributes({ fontSize: v }),
        }),
        textPanel('Lettertype reviewtekst', 'quote'),
        textPanel('Lettertype naam', 'name'),
        el(BlockEditorForm, { title: 'Reviews' },
          el('p', { style: { color: '#666', marginBottom: '16px', fontStyle: 'italic' } },
            'Voeg klantreviews rechtstreeks toe. Ze worden opgeslagen in dit blok — geen apart berichttype nodig.'
          ),

          el(FormField, null,
            Row(
              el(TextControl, { label: 'Klein kopje boven de titel', value: attributes.eyebrow, onChange: v => setAttributes({ eyebrow: v }) }),
              el(TextControl, { label: 'Anker (voor links als /#reviews)', value: attributes.anchorId, onChange: v => setAttributes({ anchorId: v }) })
            )
          ),
          el(WysiwygField, { label: 'Titel', value: attributes.heading, onChange: v => setAttributes({ heading: v }) }),
          el(FormField, null,
            el('p', { style: { fontWeight: '600', fontSize: '12px', textTransform: 'uppercase', letterSpacing: '0.1em', color: '#555', margin: '0 0 6px' } }, 'Google reviews'),
            el('p', { style: { fontSize: '12px', color: '#777', margin: '0 0 10px' } }, 'Plak hier de links van je Google Bedrijfsprofiel. Leeg laten = de Google-balk wordt niet getoond. Score en aantal vul je zelf in (optioneel).'),
            Row(
              el(TextControl, { label: 'Link naar je Google reviews', value: a.googleUrl, onChange: v => set({ googleUrl: v }), placeholder: 'https://g.page/r/...' }),
              el(TextControl, { label: 'Linktekst', value: a.googleLinkText, onChange: v => set({ googleLinkText: v }) })
            ),
            Row(
              el(TextControl, { label: '"Schrijf een review"-link', value: a.googleWriteUrl, onChange: v => set({ googleWriteUrl: v }), placeholder: 'https://g.page/r/.../review' }),
              el(TextControl, { label: 'Linktekst', value: a.googleWriteText, onChange: v => set({ googleWriteText: v }) })
            ),
            Row(
              el(TextControl, { label: 'Score (bijv. 5,0)', value: a.googleRating, onChange: v => set({ googleRating: v }) }),
              el(TextControl, { label: 'Aantal reviews', value: a.googleCount, onChange: v => set({ googleCount: v }) }),
              el(TextControl, { label: 'Tekst als er geen score is', value: a.googleIntro, onChange: v => set({ googleIntro: v }) })
            )
          ),

          el('div', { style: { marginTop: '8px' } },
            el('div', {
              style: {
                display: 'flex', justifyContent: 'space-between', alignItems: 'center',
                marginBottom: '12px', paddingBottom: '8px', borderBottom: '1px solid #eee'
              }
            },
              el('div', null,
                el('p', { style: { fontWeight: '600', fontSize: '12px', textTransform: 'uppercase', letterSpacing: '0.1em', color: '#333', margin: 0 } }, 'Reviews'),
                el('p', { style: { fontSize: '11px', color: '#999', margin: '4px 0 0' } },
                  reviews.length === 0
                    ? 'Nog geen reviews. Klik op "+ Review toevoegen".'
                    : `${reviews.length} ${reviews.length === 1 ? 'review' : 'reviews'}`
                )
              ),
              el(Button, { isPrimary: true, onClick: addReview }, '+ Review toevoegen')
            ),
            ...reviewEls
          )
        )
      );
    },
    save: () => null
  });



  // 5. Blog Preview
  registerBlockType('sg/blog-preview', {
    title: 'Blog Sneak Peek', icon: 'welcome-widgets-menus', category: 'theme',
    description: 'Toon een selectie van blogartikelen op elke pagina — ideaal voor de homepage.',
    attributes: blockAttributes['sg/blog-preview'],
    edit: ({ attributes, setAttributes }) => {
      return el('div', null,
        el(ColorPanel, {
          backgroundColor: attributes.backgroundColor,
          textColor:       attributes.textColor,
          onChangeBackground: v => setAttributes({ backgroundColor: v }),
          onChangeText:       v => setAttributes({ textColor: v }),
        }),
        el(TypographyPanel, {
          fontFamily: attributes.fontFamily,
          fontSize: attributes.fontSize,
          onChangeFontFamily: v => setAttributes({ fontFamily: v }),
          onChangeFontSize: v => setAttributes({ fontSize: v }),
        }),
        el(BlockEditorForm, { title: 'Blog Sneak Peek' },

          el(FormField, null,
            el('p', { style: { fontWeight: '600', fontSize: '12px', textTransform: 'uppercase', letterSpacing: '0.1em', color: '#555', marginBottom: '12px' } }, 'Sectie-header'),
            el('div', { style: { display: 'grid', gridTemplateColumns: '80px 1fr', gap: '12px', alignItems: 'end' } },
              el(TextControl, { label: 'N° label', value: attributes.sectionNum, onChange: v => setAttributes({ sectionNum: v }), placeholder: 'N°04' }),
              el(TextControl, { label: 'Eyebrow', value: attributes.eyebrow, onChange: v => setAttributes({ eyebrow: v }) }),
            ),
            el(WysiwygField, { label: 'Titel', value: attributes.heading, onChange: v => setAttributes({ heading: v }) }),
            el('div', { style: { display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '12px' } },
              el(TextControl, { label: 'Blog link URL', value: attributes.blogUrl, onChange: v => setAttributes({ blogUrl: v }), placeholder: '/blog' }),
              el(TextControl, { label: 'Blog link label', value: attributes.blogLinkLabel, onChange: v => setAttributes({ blogLinkLabel: v }) }),
            ),
            el(TextControl, { label: 'Linktekst onder elk bericht', value: attributes.readMoreText, onChange: v => setAttributes({ readMoreText: v }) })
          ),

          el(FormField, null,
            el('p', { style: { fontWeight: '600', fontSize: '12px', textTransform: 'uppercase', letterSpacing: '0.1em', color: '#555', marginBottom: '4px' } }, 'Bron van artikelen'),
            el(TextControl, {
              label: 'Blog Map slug (sg_blog_folder)',
              value: attributes.folderSlug,
              onChange: v => setAttributes({ folderSlug: v }),
              help: 'Vul de slug in van een Blog Map (bijv. "blogposts"). Leeglaten = meest recente sg_blog posts.',
              placeholder: 'blogposts',
            }),
            el(TextControl, {
              type: 'number',
              label: 'Aantal kaarten',
              value: attributes.numberOfPosts,
              onChange: v => setAttributes({ numberOfPosts: Math.max(1, parseInt(v) || 3) }),
            })
          )
        )
      );
    },
    save: () => null
  });

  // 6. FAQ
  registerBlockType('sg/faq', {
    title: 'FAQ', icon: 'editor-help', category: 'theme',
    attributes: blockAttributes['sg/faq'],
    edit: ({ attributes, setAttributes }) => {
      const updateFaq = (index, key, val) => {
        const newFaqs = [...attributes.faqs];
        newFaqs[index][key] = val;
        setAttributes({ faqs: newFaqs });
      };
      
      const faqElements = attributes.faqs.map((faq, i) => {
        return el('div', { key: i, style: { marginBottom: 15, background: '#f8f9f9', padding: '16px', borderRadius: '4px', border: '1px solid #ddd' } },
          el(TextControl, { label: `Question ${i+1}`, value: faq.q, onChange: v => updateFaq(i, 'q', v) }),
          el(WysiwygField, { label: 'Answer', value: faq.a, onChange: v => updateFaq(i, 'a', v) }),
          el(Button, { isDestructive: true, variant: 'link', onClick: () => {
            const newFaqs = [...attributes.faqs];
            newFaqs.splice(i, 1);
            setAttributes({ faqs: newFaqs });
          } }, 'Remove FAQ')
        );
      });

      return el('div', null,
        el(ColorPanel, {
          backgroundColor: attributes.backgroundColor,
          textColor: attributes.textColor,
          onChangeBackground: v => setAttributes({ backgroundColor: v }),
          onChangeText: v => setAttributes({ textColor: v }),
        }),
        el(TypographyPanel, {
          fontFamily: attributes.fontFamily,
          fontSize: attributes.fontSize,
          onChangeFontFamily: v => setAttributes({ fontFamily: v }),
          onChangeFontSize: v => setAttributes({ fontSize: v }),
        }),
        el(BlockEditorForm, { title: 'FAQ Section' },
        el(FormField, null, el(TextControl, { label: 'Eyebrow', value: attributes.eyebrow, onChange: v => setAttributes({ eyebrow: v }) })),
        el(WysiwygField, { label: 'Heading', value: attributes.heading, onChange: v => setAttributes({ heading: v }) }),
        el(FormField, null, 
          el('h4', { style: { margin: '0 0 16px 0' } }, 'Questions & Answers'),
          ...faqElements,
          el(Button, { isSecondary: true, onClick: () => setAttributes({ faqs: [...attributes.faqs, { q: '', a: '' }] }) }, '+ Add FAQ')
        )
      )
    );
    },
    save: () => null
  });

  // 7. Socials Cards (formerly Instagram Grid)
  registerBlockType('sg/instagram', {
    title: 'Socials Grid', icon: 'share', category: 'theme',
    description: 'Toon meerdere sociale kanalen (Instagram, TikTok, etc.) elk in een eigen kaart met foto\'s en een CTA knop.',
    attributes: blockAttributes['sg/instagram'],
    edit: ({ attributes, setAttributes }) => {
      const socials = attributes.socials || [];

      const platformOptions = [
        { label: 'Instagram', value: 'instagram' },
        { label: 'TikTok',    value: 'tiktok' },
        { label: 'Facebook',  value: 'facebook' },
        { label: 'Pinterest', value: 'pinterest' },
      ];

      const platformLabel = { instagram: 'Instagram', tiktok: 'TikTok', facebook: 'Facebook', pinterest: 'Pinterest' };

      // ── Helpers ──
      const addSocial = () =>
        setAttributes({ socials: [...socials, { platform: 'instagram', handleText: '', handleUrl: '', followerCount: '', ctaText: 'Volgen op Instagram', imageCount: 4, images: [] }] });

      const removeSocial = (si) => {
        const next = [...socials]; next.splice(si, 1);
        setAttributes({ socials: next });
      };

      const updateSocial = (si, key, val) => {
        const next = socials.map((s, i) => i === si ? { ...s, [key]: val } : s);
        setAttributes({ socials: next });
      };

      const updateSocialImage = (si, ii, media) => {
        const next = socials.map((s, i) => {
          if (i !== si) return s;
          const imgs = [...(s.images || [])];
          imgs[ii] = { id: media.id, url: media.url };
          return { ...s, images: imgs };
        });
        setAttributes({ socials: next });
      };

      // ── Build card UI ──
      const socialEls = socials.map((social, si) => {
        const count = Math.min(Math.max(social.imageCount != null ? parseInt(social.imageCount) : 4, 0), 4);
        const imgSlots = [];
        for (let i = 0; i < count; i++) {
          imgSlots.push(el(ImageSelect, {
            key: i,
            label: `Foto ${i + 1}`,
            value: (social.images || [])[i],
            onChange: m => updateSocialImage(si, i, m),
          }));
        }

        return el('div', {
          key: si,
          style: { border: '1px solid #ddd', borderRadius: '8px', marginBottom: '12px', overflow: 'hidden' }
        },
          // Header bar
          el('div', { style: { display: 'flex', alignItems: 'center', gap: '10px', padding: '10px 14px', background: '#f5f5f5', borderBottom: '1px solid #ddd' } },
            el('strong', { style: { fontSize: '13px', flex: 1, color: '#333' } }, `${platformLabel[social.platform] || 'Social'} ${si + 1}`),
            el(Button, { isDestructive: true, variant: 'secondary', style: { flexShrink: 0 }, onClick: () => removeSocial(si) }, '✕')
          ),

          el('div', { style: { padding: '14px', display: 'flex', flexDirection: 'column', gap: '12px' } },

            // Platform picker + image count
            el('div', { style: { display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '12px' } },
              el('div', null,
                el('p', { style: { margin: '0 0 6px', fontSize: '11px', fontWeight: '600', textTransform: 'uppercase', color: '#555' } }, 'Platform'),
                el('div', { style: { display: 'flex', gap: '5px', flexWrap: 'wrap' } },
                  platformOptions.map(opt =>
                    el('button', {
                      key: opt.value, type: 'button',
                      onClick: () => updateSocial(si, 'platform', opt.value),
                      style: {
                        padding: '4px 10px', fontSize: '11px', borderRadius: '4px', cursor: 'pointer',
                        border: `1px solid ${social.platform === opt.value ? '#1e1e1e' : '#ddd'}`,
                        background: social.platform === opt.value ? '#1e1e1e' : '#fff',
                        color: social.platform === opt.value ? '#fff' : '#555',
                        fontWeight: social.platform === opt.value ? '600' : '400',
                      }
                    }, opt.label)
                  )
                )
              ),
              el('div', null,
                el('p', { style: { margin: '0 0 6px', fontSize: '11px', fontWeight: '600', textTransform: 'uppercase', color: '#555' } }, "Aantal foto's"),
                el('div', { style: { display: 'flex', gap: '5px' } },
                  [0, 1, 2, 3, 4].map(n =>
                    el('button', {
                      key: n, type: 'button',
                      onClick: () => updateSocial(si, 'imageCount', n),
                      style: {
                        padding: '4px 10px', fontSize: '12px', borderRadius: '4px', cursor: 'pointer',
                        border: `1px solid ${count === n ? '#1e1e1e' : '#ddd'}`,
                        background: count === n ? '#1e1e1e' : '#fff',
                        color: count === n ? '#fff' : '#555',
                      }
                    }, n === 0 ? 'Geen' : `${n}`)
                  )
                )
              )
            ),

            // Handle + URL + followers + CTA
            el('div', { style: { display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '10px' } },
              el(TextControl, { label: 'Handle (@)', value: social.handleText, onChange: v => updateSocial(si, 'handleText', v), placeholder: '@studio.glimlach' }),
              el(TextControl, { label: 'Profiel URL', value: social.handleUrl, onChange: v => updateSocial(si, 'handleUrl', v), placeholder: 'https://instagram.com/...' }),
              el(TextControl, { label: 'Volgers (optioneel, bijv. "12K")', value: social.followerCount || '', onChange: v => updateSocial(si, 'followerCount', v), placeholder: '12K' }),
              si === 0 ? el(TextControl, { label: 'Label onder het aantal (geldt voor alle kaarten)', value: attributes.followersLabel, onChange: v => setAttributes({ followersLabel: v }) }) : null,
              el(TextControl, { label: 'Knoptekst', value: social.ctaText || '', onChange: v => updateSocial(si, 'ctaText', v), placeholder: 'Volgen op Instagram' }),
            ),

            // Image slots
            count > 0 && el('div', null,
              el('p', { style: { fontWeight: '600', fontSize: '11px', textTransform: 'uppercase', color: '#555', margin: '0 0 8px' } }, `Foto's (${count} — worden 2×${Math.ceil(count/2)} in de kaart)`),
              el('div', { style: { display: 'grid', gridTemplateColumns: 'repeat(4, 1fr)', gap: '8px' } }, ...imgSlots)
            )
          )
        );
      });

      return el('div', null,
        el(ColorPanel, {
          backgroundColor: attributes.backgroundColor,
          textColor: attributes.textColor,
          onChangeBackground: v => setAttributes({ backgroundColor: v }),
          onChangeText: v => setAttributes({ textColor: v }),
        }),
        el(TypographyPanel, {
          fontFamily: attributes.fontFamily,
          fontSize: attributes.fontSize,
          onChangeFontFamily: v => setAttributes({ fontFamily: v }),
          onChangeFontSize: v => setAttributes({ fontSize: v }),
        }),
        el(BlockEditorForm, { title: 'Socials Cards' },
          el('p', { style: { color: '#666', marginBottom: '16px', fontStyle: 'italic' } },
            'Elk sociaal kanaal verschijnt als een eigen kaart met foto\'s, profielinfo en een knop. Instagram en Facebook tonen vanzelf de nieuwste berichten zodra ze gekoppeld zijn onder Instellingen → Social media. De foto\'s die je hier kiest zijn dan alleen reserve.'
          ),
          el(FormField, null,
            el(TextControl, { label: 'Eyebrow tekst', value: attributes.eyebrow, onChange: v => setAttributes({ eyebrow: v }) }),
            el(WysiwygField, { label: 'Sectietitel', value: attributes.heading, onChange: v => setAttributes({ heading: v }) })
          ),
          el('div', { style: { marginTop: '8px' } },
            el('div', {
              style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '12px', paddingBottom: '8px', borderBottom: '1px solid #eee' }
            },
              el('div', null,
                el('p', { style: { fontWeight: '600', fontSize: '12px', textTransform: 'uppercase', letterSpacing: '0.1em', color: '#333', margin: 0 } }, 'Sociale kanalen'),
                el('p', { style: { fontSize: '11px', color: '#999', margin: '4px 0 0' } },
                  `${socials.length} ${socials.length === 1 ? 'kanaal' : 'kanalen'}`
                )
              ),
              el(Button, { isPrimary: true, onClick: addSocial }, '+ Kanaal toevoegen')
            ),
            ...socialEls
          )
        )
      );
    },
    save: () => null
  });


  // 7b. Catching Finisher

  registerBlockType('sg/catching-finisher', {
    title: 'Catching Finisher', icon: 'flag', category: 'theme',
    description: 'Een warme afsluiter met scripttitel "Laat ons jullie verhaal vastleggen" en een Plan-afspraak knop.',
    attributes: blockAttributes['sg/catching-finisher'],
    edit: ({ attributes, setAttributes }) => {
      return el('div', null,
        el(ColorPanel, {
          backgroundColor: attributes.backgroundColor,
          textColor:       attributes.textColor,
          onChangeBackground: v => setAttributes({ backgroundColor: v }),
          onChangeText:       v => setAttributes({ textColor: v }),
        }),
        el(TypographyPanel, {
          fontFamily: attributes.fontFamily,
          fontSize: attributes.fontSize,
          onChangeFontFamily: v => setAttributes({ fontFamily: v }),
          onChangeFontSize: v => setAttributes({ fontSize: v }),
        }),
        el(BlockEditorForm, { title: 'Catching Finisher' },
          el('p', { style: { color: '#666', marginBottom: '16px', fontStyle: 'italic' } },
            'Een afsluiter met titel, subtekst en een Plan afspraak knop.'
          ),
          el(FormField, null,
            el(TextControl, { label: 'Eyebrow', value: attributes.eyebrow, onChange: v => setAttributes({ eyebrow: v }) })
          ),
          el(WysiwygField, { label: 'Titel', value: attributes.heading, onChange: v => setAttributes({ heading: v }) }),
          el(FormField, null,
            el(TextareaControl, {
              label: 'Subtekst',
              value: attributes.subtext,
              onChange: v => setAttributes({ subtext: v }),
              rows: 3,
            })
          ),
          el(FormField, null,
            el(TextControl, { label: 'Knoptekst (opent boekingsmodal)', value: attributes.buttonText, onChange: v => setAttributes({ buttonText: v }) })
          )
        )
      );
    },
    save: () => null
  });

  // 8. CTA
  registerBlockType('sg/cta', {
    title: 'CTA (Call to Action)', icon: 'megaphone', category: 'theme',
    attributes: blockAttributes['sg/cta'],
    edit: ({ attributes, setAttributes }) => {
      return el('div', null,
        el(ColorPanel, {
          backgroundColor: attributes.backgroundColor,
          textColor: attributes.textColor,
          onChangeBackground: v => setAttributes({ backgroundColor: v }),
          onChangeText: v => setAttributes({ textColor: v }),
        }),
        el(TypographyPanel, {
          fontFamily: attributes.fontFamily,
          fontSize: attributes.fontSize,
          onChangeFontFamily: v => setAttributes({ fontFamily: v }),
          onChangeFontSize: v => setAttributes({ fontSize: v }),
        }),
        el(BlockEditorForm, { title: 'Call to Action' },
        el(FormField, null, el(TextControl, { label: 'Eyebrow', value: attributes.eyebrow, onChange: v => setAttributes({ eyebrow: v }) })),
        el(WysiwygField, { label: 'Heading', value: attributes.heading, onChange: v => setAttributes({ heading: v }) }),
        el(WysiwygField, { label: 'Subtext', value: attributes.subtext, onChange: v => setAttributes({ subtext: v }) }),
        el(FormField, null, el(TextControl, { label: 'Primary Button Text (Opens Booking Modal)', value: attributes.primaryButtonText, onChange: v => setAttributes({ primaryButtonText: v }) })),
        el(FormField, null, el(TextControl, { label: 'Secondary Button Text', value: attributes.secondaryButtonText, onChange: v => setAttributes({ secondaryButtonText: v }) })),
        el(FormField, null, el(TextControl, { label: 'Secondary Button URL', value: attributes.secondaryButtonUrl, onChange: v => setAttributes({ secondaryButtonUrl: v }) }))
      )
    );
    },
    save: () => null
  });

  // 9. Appointment
  registerBlockType('sg/appointment', {
    title: 'Appointment Booking Modal', icon: 'calendar', category: 'theme',
    attributes: blockAttributes['sg/appointment'],
    edit: ({ attributes, setAttributes }) => {
      return el('div', null,
        el(TypographyPanel, {
          fontFamily: attributes.fontFamily,
          fontSize: attributes.fontSize,
          onChangeFontFamily: v => setAttributes({ fontFamily: v }),
          onChangeFontSize: v => setAttributes({ fontSize: v }),
        }),
        el(BlockEditorForm, { title: 'Appointment System' },
        el('p', { style: { color: '#666', marginBottom: '20px' } }, 'This block configures the hidden booking popup. It should only be added once per page.'),
        el(FormField, null, el(TextareaControl, { label: 'Success Message', value: attributes.successMessage, onChange: v => setAttributes({ successMessage: v }) })),
        el('p', { style: { color: '#666', fontSize: '13px' } }, "Shoot types are read automatically from the Price Overview block's packages — add or rename a package there and the planner updates with it.")
      )
      );
    },
    save: () => null
  });

  // 10. Price Overview
  registerBlockType('sg/prices', {
    title: 'Aanbod / prijzen', icon: 'tag', category: 'theme',
    description: 'Overzicht van je shoots: titel, foto, prijs, korte opsomming en een "meer info"-knop.',
    attributes: blockAttributes['sg/prices'],
    edit: ({ attributes: a, setAttributes: set }) => {
      const pkgs = a.packages || [];
      const update = (i, key, val) => { const next = [...pkgs]; next[i] = { ...next[i], [key]: val }; set({ packages: next }); };
      const move = (from, to) => { const next = [...pkgs]; const [m] = next.splice(from, 1); next.splice(to, 0, m); set({ packages: next }); };
      const textPanel = (title, key) => el(QuotePanel, {
        title, fontFamily: a[`${key}FontFamily`], fontSize: a[`${key}FontSize`], color: a[`${key}Color`],
        onChangeFontFamily: v => set({ [`${key}FontFamily`]: v }), onChangeFontSize: v => set({ [`${key}FontSize`]: v }), onChangeColor: v => set({ [`${key}Color`]: v }),
      });

      const pkgEls = pkgs.map((pkg, i) =>
        el('div', { key: i, style: { marginBottom: '12px', background: '#f8f9f9', padding: '16px', borderRadius: '4px', border: '1px solid #ddd' } },
          el('div', { style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '12px' } },
            el('strong', { style: { fontSize: '13px' } }, pkg.name || `Shoot ${i + 1}`),
            el('div', { style: { display: 'flex', gap: '4px' } },
              el(Button, { variant: 'secondary', size: 'small', disabled: i === 0, onClick: () => move(i, i - 1) }, '↑'),
              el(Button, { variant: 'secondary', size: 'small', disabled: i === pkgs.length - 1, onClick: () => move(i, i + 1) }, '↓'),
              el(Button, { isDestructive: true, variant: 'link', style: { marginLeft: '8px' }, onClick: () => set({ packages: pkgs.filter((_, j) => j !== i) }) }, '✕ Verwijderen')
            )
          ),
          el('div', { style: { display: 'grid', gridTemplateColumns: '160px 1fr', gap: '16px' } },
            el(ImageSelect, { label: 'Foto', value: { id: pkg.imageId, url: pkg.imageUrl }, onChange: m => { const next = [...pkgs]; next[i] = { ...next[i], imageId: m.id, imageUrl: m.url }; set({ packages: next }); } }),
            el('div', null,
              Row(
                el(TextControl, { label: 'Titel', value: pkg.name, onChange: v => update(i, 'name', v) }),
                el(TextControl, { label: 'Label boven de kaart', value: pkg.sub, onChange: v => update(i, 'sub', v), placeholder: '0 – 3 weken' })
              ),
              Row(
                el(TextControl, { label: 'Voor de prijs (optioneel)', value: pkg.pricePrefix || '', onChange: v => update(i, 'pricePrefix', v), placeholder: 'vanaf' }),
                el(TextControl, { label: 'Prijs', value: pkg.price, onChange: v => update(i, 'price', v), placeholder: '€ 295' })
              ),
              el(TextareaControl, { label: 'Wat zit erin (één punt per regel)', value: pkg.includes, onChange: v => update(i, 'includes', v), rows: 4 }),
              Row(
                el(TextControl, { label: 'Pagina voor "meer info" (leeg = opent boeking)', value: pkg.url || '', onChange: v => update(i, 'url', v), placeholder: '/newborn-shoot' }),
                el(TextControl, { label: 'Eigen tekst "meer info"-knop (optioneel)', value: pkg.buttonText || '', onChange: v => update(i, 'buttonText', v) })
              )
            )
          )
        )
      );

      return el('div', null,
        el(ColorsPanel, { colors: [
          { label: 'Achtergrond', value: a.backgroundColor, onChange: v => set({ backgroundColor: v }) },
          { label: 'Tekst', value: a.textColor, onChange: v => set({ textColor: v }) },
          { label: 'Kaart', value: a.cardColor, onChange: v => set({ cardColor: v }) },
          { label: 'Label boven de kaart', value: a.tagColor, onChange: v => set({ tagColor: v }) },
          { label: 'Knop', value: a.buttonColor, onChange: v => set({ buttonColor: v }) },
          { label: 'Knoptekst', value: a.buttonTextColor, onChange: v => set({ buttonTextColor: v }) },
        ] }),
        el(TypographyPanel, {
          fontFamily: a.fontFamily, fontSize: a.fontSize,
          onChangeFontFamily: v => set({ fontFamily: v }), onChangeFontSize: v => set({ fontSize: v }),
        }),
        textPanel('Lettertype ondertitel', 'subtitle'),
        textPanel('Lettertype titel per shoot', 'cardTitle'),
        textPanel('Lettertype prijs', 'price'),
        el(BlockEditorForm, { title: 'Aanbod / prijzen' },
          el(WysiwygField, { label: 'Titel', value: a.heading, onChange: v => set({ heading: v }) }),
          el(FormField, null,
            Row(
              el(TextControl, { label: 'Ondertitel', value: a.eyebrow, onChange: v => set({ eyebrow: v }) }),
              el(SelectControl, { label: 'Kaarten naast elkaar', value: String(a.columns || 0), options: [
                { label: 'Automatisch', value: '0' }, { label: '2', value: '2' }, { label: '3', value: '3' }, { label: '4', value: '4' },
              ], onChange: v => set({ columns: parseInt(v) }) }),
              el(TextControl, { label: 'Anker (voor links als /#aanbod)', value: a.anchorId, onChange: v => set({ anchorId: v }) })
            )
          ),
          el(FormField, null,
            el('p', { style: { fontWeight: '600', fontSize: '12px', textTransform: 'uppercase', letterSpacing: '0.1em', color: '#555', marginBottom: '12px' } }, 'Shoots'),
            ...pkgEls,
            el(Button, { variant: 'secondary', onClick: () => set({ packages: [...pkgs, { name: 'Nieuwe shoot', sub: '', price: '€ 0', includes: '' }] }) }, '+ Shoot toevoegen')
          ),
          el(FormField, null,
            Row(
              el(TextControl, { label: 'Tekst knop naar de infopagina', value: a.moreInfoText, onChange: v => set({ moreInfoText: v }) }),
              el(TextControl, { label: 'Tekst knop "direct plannen"', value: a.bookText, onChange: v => set({ bookText: v }) })
            ),
            el(ToggleControl, {
              label: 'Ook een knop om de shoot direct te plannen',
              help: 'Opent het boekingsformulier met deze shoot al gekozen. Een shoot zonder infopagina krijgt deze knop altijd.',
              checked: a.showBookButton !== false,
              onChange: v => set({ showBookButton: v }),
            })
          ),
          el(FormField, null,
            el('p', { style: { fontWeight: '600', fontSize: '12px', textTransform: 'uppercase', letterSpacing: '0.1em', color: '#555', margin: '0 0 10px' } }, 'Losse melding onder de kaarten (bijv. minishoots)'),
            el(TextControl, { label: 'Kopje', value: a.noteTitle, onChange: v => set({ noteTitle: v }) }),
            el(TextareaControl, { label: 'Tekst', value: a.note, onChange: v => set({ note: v }) }),
            Row(
              el(TextControl, { label: 'Linktekst', value: a.noteLinkText, onChange: v => set({ noteLinkText: v }) }),
              el(TextControl, { label: 'Link (bijv. je Instagram)', value: a.noteLinkUrl, onChange: v => set({ noteLinkUrl: v }), placeholder: 'https://www.instagram.com/...' })
            )
          )
        )
      );
    },
    save: () => null
  });

  // 11. Package Detail
  registerBlockType('sg/package-detail', {
    title: 'Package Detail', icon: 'media-document', category: 'theme',
    description: 'Full description page for a single shoot package.',
    attributes: blockAttributes['sg/package-detail'],
    edit: ({ attributes, setAttributes }) => {
      const updateFeature = (index, val) => {
        const items = [...attributes.asideFeatures];
        items[index] = val;
        setAttributes({ asideFeatures: items });
      };
      const removeFeature = (index) => {
        const items = [...attributes.asideFeatures];
        items.splice(index, 1);
        setAttributes({ asideFeatures: items });
      };

      return el('div', null,
        el(ColorsPanel, { colors: [
          { label: 'Tekst: achtergrond', value: attributes.backgroundColor, onChange: v => setAttributes({ backgroundColor: v }) },
          { label: 'Tekst: letters', value: attributes.textColor, onChange: v => setAttributes({ textColor: v }) },
          { label: 'Pointers: achtergrond', value: attributes.pointersBackground, onChange: v => setAttributes({ pointersBackground: v }) },
          { label: 'Prijs: achtergrond', value: attributes.priceBackground, onChange: v => setAttributes({ priceBackground: v }) },
          { label: 'Prijs: letters (leeg = zelfde als tekst)', value: attributes.priceText, onChange: v => setAttributes({ priceText: v }) },
        ] }),
        el(TypographyPanel, {
          fontFamily: attributes.fontFamily,
          fontSize: attributes.fontSize,
          onChangeFontFamily: v => setAttributes({ fontFamily: v }),
          onChangeFontSize: v => setAttributes({ fontSize: v }),
        }),
        el(BlockEditorForm, { title: 'Package Detail Page' },
          el('p', { style: { color: '#666', marginBottom: '16px', fontStyle: 'italic' } }, 'This block renders the full description for one shoot package.'),

          el(GalleryField, {
            label: 'Foto carrousel bovenaan',
            help: 'De naam van het pakket komt als titel over de foto\'s te staan.',
            value: attributes.images.length ? attributes.images : (attributes.imageId ? [{ id: attributes.imageId, url: attributes.imageUrl }] : []),
            onChange: images => setAttributes({ images, imageId: undefined, imageUrl: undefined }),
          }),

          // ── Main fields
          el(FormField, null,
            el(TextControl, { label: 'Package Name', value: attributes.packageName, onChange: v => setAttributes({ packageName: v }) }),
            el(TextControl, { label: 'Subtitle (e.g. 0\u20132 weken)', value: attributes.subtitle, onChange: v => setAttributes({ subtitle: v }) }),
            el(TextControl, { label: 'Price', value: attributes.price, onChange: v => setAttributes({ price: v }) }),
          ),
          el(WysiwygField, { label: 'Description', value: attributes.description, onChange: v => setAttributes({ description: v }), placeholder: 'Beschrijf dit pakket...' }),
          el(WysiwygField, { label: 'Wat is inbegrepen', value: attributes.includes, onChange: v => setAttributes({ includes: v }), placeholder: 'Bijv: \u2022 1,5 uur shoot' }),
          el(FormField, null,
            el(TextControl, { label: 'Back Link Text (top)', value: attributes.backText, onChange: v => setAttributes({ backText: v }) }),
            el(TextControl, { label: 'Price Label', value: attributes.priceLabel, onChange: v => setAttributes({ priceLabel: v }) }),
            el(TextControl, { label: '"Wat zit erin" Label', value: attributes.pullLabel, onChange: v => setAttributes({ pullLabel: v }) }),
            el(TextControl, { label: 'Back Link Text (bottom)', value: attributes.bottomLinkText, onChange: v => setAttributes({ bottomLinkText: v }) }),
          ),

          // ── Aside / booking card fields
          el('div', { style: { borderTop: '2px solid #1e1e1e', marginTop: '24px', paddingTop: '20px' } },
            el('p', { style: { fontWeight: '700', fontSize: '13px', textTransform: 'uppercase', letterSpacing: '0.08em', marginBottom: '16px' } }, '\u2014 Booking Card'),
            el(FormField, null,
              el(TextControl, { label: 'Button Text', value: attributes.ctaText, onChange: v => setAttributes({ ctaText: v }) }),
              el(TextareaControl, { label: 'Card Subtext', value: attributes.asideNote, onChange: v => setAttributes({ asideNote: v }), help: 'Short note shown below the price (e.g. what is included in the price).' })
            ),
            el(FormField, null,
              el('p', { style: { fontWeight: '600', fontSize: '12px', textTransform: 'uppercase', letterSpacing: '0.1em', color: '#555', marginBottom: '8px' } }, 'Pointers (checkmarks below button)'),
              ...attributes.asideFeatures.map((feat, i) =>
                el('div', { key: i, style: { display: 'flex', gap: '8px', alignItems: 'center', marginBottom: '6px' } },
                  el(TextControl, {
                    value: feat,
                    onChange: v => updateFeature(i, v),
                    style: { flex: 1, marginBottom: 0 }
                  }),
                  el(Button, { isDestructive: true, variant: 'link', onClick: () => removeFeature(i) }, '\u2715')
                )
              ),
              el(Button, {
                isSecondary: true,
                style: { marginTop: '8px' },
                onClick: () => setAttributes({ asideFeatures: [...attributes.asideFeatures, 'Nieuw punt'] })
              }, '+ Add pointer')
            )
          )
        )
      );
    },
    save: () => null
  });

  // 12. Blog Archive (full blog overview page block)
  registerBlockType('sg/blog-archive', {
    title: 'Blog — Volledig overzicht', icon: 'admin-post', category: 'theme',
    description: 'Blog archive page: hero header, category filter pills, and a manually curated grid of posts with links.',
    attributes: blockAttributes['sg/blog-archive'],
    edit: ({ attributes, setAttributes }) => {
      const cats = attributes.categories || [];

      // ── Tone options for placeholder color ─────────────────────────
      const toneOptions = [
        { label: 'Clay',    value: 'clay'   },
        { label: 'Sage',    value: 'sage'   },
        { label: 'Warm',    value: 'warm'   },
        { label: 'Cream',   value: 'cream'  },
        { label: 'Muted',   value: 'muted'  },
        { label: 'Sand',    value: 'sand'   },
        { label: 'Deep',    value: 'deep'   },
      ];

      // ── Category helpers ───────────────────────────────────────────
      const addCat = () =>
        setAttributes({ categories: [...cats, { key: 'nieuw', label: 'Nieuwe categorie', posts: [] }] });

      const removeCat = (ci) => {
        const next = [...cats]; next.splice(ci, 1);
        setAttributes({ categories: next });
      };

      const updateCat = (ci, field, val) => {
        const next = cats.map((c, i) => i === ci ? { ...c, [field]: val } : c);
        setAttributes({ categories: next });
      };

      // ── Post helpers ───────────────────────────────────────────────
      const addPost = (ci) => {
        const next = cats.map((c, i) => i !== ci ? c : {
          ...c, posts: [...(c.posts || []), {
            title: '', excerpt: '', date: '', tag: '', imageId: null, imageUrl: '', url: '', tone: 'clay'
          }]
        });
        setAttributes({ categories: next });
      };

      const removePost = (ci, pi) => {
        const next = cats.map((c, i) => {
          if (i !== ci) return c;
          const posts = [...(c.posts || [])]; posts.splice(pi, 1);
          return { ...c, posts };
        });
        setAttributes({ categories: next });
      };

      const updatePost = (ci, pi, field, val) => {
        const next = cats.map((c, i) => {
          if (i !== ci) return c;
          const posts = (c.posts || []).map((p, j) => j === pi ? { ...p, [field]: val } : p);
          return { ...c, posts };
        });
        setAttributes({ categories: next });
      };

      const updatePostImage = (ci, pi, media) => {
        updatePost(ci, pi, 'imageId', media.id);
        const next = cats.map((c, i) => {
          if (i !== ci) return c;
          const posts = (c.posts || []).map((p, j) =>
            j === pi ? { ...p, imageId: media.id, imageUrl: media.url } : p
          );
          return { ...c, posts };
        });
        setAttributes({ categories: next });
      };

      // ── UI ─────────────────────────────────────────────────────────
      const catStyle = { border: '1px solid #ddd', borderRadius: '6px', marginBottom: '16px', overflow: 'hidden' };
      const catHeaderStyle = { display: 'flex', alignItems: 'center', gap: '10px', padding: '10px 14px', background: '#f0f0f0', borderBottom: '1px solid #ddd' };
      const postCardStyle  = { border: '1px solid #e8e8e8', borderRadius: '4px', padding: '12px', marginBottom: '10px', background: '#fafafa' };

      const catEls = cats.map((cat, ci) => {
        const postEls = (cat.posts || []).map((post, pi) =>
          el('div', { key: pi, style: postCardStyle },
            el('div', { style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '10px' } },
              el('strong', { style: { fontSize: '12px', color: '#555' } }, `Bericht ${pi + 1}`),
              el(Button, { isDestructive: true, variant: 'link', style: { fontSize: '11px' }, onClick: () => removePost(ci, pi) }, '✕ Verwijder')
            ),
            el('div', { style: { display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '8px' } },
              el(TextControl, { label: 'Titel',   value: post.title,   onChange: v => updatePost(ci, pi, 'title',   v) }),
              el(TextControl, { label: 'Tag (weergegeven in meta)', value: post.tag, onChange: v => updatePost(ci, pi, 'tag', v) }),
              el(TextControl, { label: 'Datum',   value: post.date,    onChange: v => updatePost(ci, pi, 'date',    v) }),
              el(TextControl, { label: 'URL (link naar het bericht)', value: post.url, onChange: v => updatePost(ci, pi, 'url', v) }),
            ),
            el(TextareaControl, { label: 'Samenvatting', value: post.excerpt, rows: 2, onChange: v => updatePost(ci, pi, 'excerpt', v) }),
            el('div', { style: { display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '8px', marginTop: '6px' } },
              el(ImageSelect, {
                label: 'Afbeelding',
                value: { id: post.imageId, url: post.imageUrl },
                onChange: m => updatePostImage(ci, pi, m),
              }),
              el(SelectControl, {
                label: 'Plaatshouder kleur (als geen foto)',
                value: post.tone || 'clay',
                options: toneOptions,
                onChange: v => updatePost(ci, pi, 'tone', v),
              })
            )
          )
        );

        return el('div', { key: ci, style: catStyle },
          el('div', { style: catHeaderStyle },
            el('div', { style: { display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '8px', flex: 1 } },
              el(TextControl, { label: 'Categorienaam (weergegeven op knop)', value: cat.label, onChange: v => updateCat(ci, 'label', v) }),
              el(TextControl, { label: 'Categorieslug (intern, bijv. "shoots")', value: cat.key, onChange: v => updateCat(ci, 'key', v) }),
            ),
            el(Button, { isDestructive: true, variant: 'secondary', style: { flexShrink: 0, marginTop: '24px' }, onClick: () => removeCat(ci) }, '✕ Verwijder')
          ),
          el('div', { style: { padding: '12px 14px' } },
            postEls.length === 0
              ? el('p', { style: { color: '#999', fontSize: '12px', margin: '0 0 10px' } }, 'Geen berichten. Klik op "+ Bericht toevoegen".')
              : postEls,
            el(Button, { isSecondary: true, onClick: () => addPost(ci) }, '+ Bericht toevoegen')
          )
        );
      });

      const totalPosts = cats.reduce((n, c) => n + (c.posts || []).length, 0);

      return el('div', null,
        el(ColorPanel, {
          backgroundColor: attributes.backgroundColor,
          textColor: attributes.textColor,
          onChangeBackground: v => setAttributes({ backgroundColor: v }),
          onChangeText:       v => setAttributes({ textColor: v }),
        }),
        el(TypographyPanel, {
          fontFamily: attributes.fontFamily,
          fontSize: attributes.fontSize,
          onChangeFontFamily: v => setAttributes({ fontFamily: v }),
          onChangeFontSize: v => setAttributes({ fontSize: v }),
        }),
        el(BlockEditorForm, { title: 'Blog — Volledig overzicht' },
          el('p', { style: { color: '#666', marginBottom: '16px', fontStyle: 'italic' } },
            "Voeg categorieën toe en vul per categorie de berichten in. Bezoekers zien alle berichten en kunnen filteren per categorie."
          ),

          // ── Hero meta ──────────────────────────────────────────
          el(FormField, null,
            el(TextControl, { label: 'Eyebrow', value: attributes.eyebrow, onChange: v => setAttributes({ eyebrow: v }) }),
          ),
          el(WysiwygField, { label: 'Koptekst (HTML toegestaan — gebruik <span class="script"> voor handschrift)', value: attributes.heading, onChange: v => setAttributes({ heading: v }) }),
          el(WysiwygField, { label: 'Subtekst', value: attributes.subtext, onChange: v => setAttributes({ subtext: v }) }),

          // ── Source: automatic (Blog Map) or hand-curated ────────
          el(FormField, null,
            el(SelectControl, {
              label: 'Berichten',
              value: attributes.source || 'auto',
              options: [
                { label: 'Automatisch: alle pagina\'s uit een Blog Map (aanbevolen)', value: 'auto' },
                { label: 'Handmatig: zelf categorieën en berichten invullen', value: 'manual' },
              ],
              onChange: v => setAttributes({ source: v }),
              help: (attributes.source || 'auto') === 'auto'
                ? 'Nieuwe blogpagina\'s met deze Blog Map verschijnen vanzelf, nieuwste eerst. De filterknoppen komen uit het veld "Categorie" van elk artikel.'
                : 'Je beheert de lijst hieronder zelf.',
            }),
            (attributes.source || 'auto') === 'auto' && el(TextControl, {
              label: 'Blog Map slug',
              value: attributes.folderSlug,
              onChange: v => setAttributes({ folderSlug: v }),
              placeholder: 'blogposts',
            }),
            el(TextControl, { label: 'Naam van de "Alles"-filter', value: attributes.allLabel, onChange: v => setAttributes({ allLabel: v }) })
          ),

          // ── Categories & posts (manual mode only) ─────────────
          attributes.source === 'manual' && el('div', { style: { marginTop: '8px' } },
            el('div', {
              style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '12px', paddingBottom: '8px', borderBottom: '1px solid #eee' }
            },
              el('div', null,
                el('p', { style: { fontWeight: '600', fontSize: '12px', textTransform: 'uppercase', letterSpacing: '0.1em', color: '#333', margin: 0 } }, "Categorieën & berichten"),
                el('p', { style: { fontSize: '11px', color: '#999', margin: '4px 0 0' } },
                  cats.length === 0
                    ? "Nog geen categorieën. Voeg er een toe."
                    : `${cats.length} ${cats.length === 1 ? 'categorie' : 'categorieën'} · ${totalPosts} berichten`
                )
              ),
              el(Button, { isPrimary: true, onClick: addCat }, '+ Categorie toevoegen')
            ),
            ...catEls
          )
        )
      );
    },
    save: () => null
  });

  // 13. Footer
  registerBlockType('sg/footer', {
    title: 'Site Footer', icon: 'flag', category: 'theme',
    description: 'The site-wide footer with studio info, navigation, contact details, location, and social media links.',
    attributes: blockAttributes['sg/footer'],
    edit: ({ attributes, setAttributes }) => {
      const { ToggleControl, SelectControl } = wp.components;

      /* ── Helpers ── */
      const updateNav = (i, key, val) => {
        const items = [...attributes.navItems];
        items[i] = { ...items[i], [key]: val };
        setAttributes({ navItems: items });
      };
      const removeNav = (i) => {
        const items = [...attributes.navItems];
        items.splice(i, 1);
        setAttributes({ navItems: items });
      };
      const moveNav = (i, dir) => {
        const items = [...attributes.navItems];
        const t = i + dir;
        if (t < 0 || t >= items.length) return;
        [items[i], items[t]] = [items[t], items[i]];
        setAttributes({ navItems: items });
      };

      const updateSocial = (i, key, val) => {
        const items = [...attributes.socials];
        items[i] = { ...items[i], [key]: val };
        setAttributes({ socials: items });
      };
      const removeSocial = (i) => {
        const items = [...attributes.socials];
        items.splice(i, 1);
        setAttributes({ socials: items });
      };

      const btnStyle = (disabled) => ({
        display: 'flex', alignItems: 'center', justifyContent: 'center',
        width: '26px', height: '26px', border: '1px solid #ddd', borderRadius: '3px',
        background: disabled ? '#f8f9f9' : '#fff', color: disabled ? '#ccc' : '#555',
        cursor: disabled ? 'default' : 'pointer', fontSize: '12px', lineHeight: 1, flexShrink: 0,
      });

      const platformOptions = [
        { label: 'Instagram', value: 'instagram' },
        { label: 'TikTok',    value: 'tiktok' },
        { label: 'Facebook',  value: 'facebook' },
        { label: 'Pinterest', value: 'pinterest' },
      ];

      /* ── Nav items ── */
      const navEls = attributes.navItems.map((item, i) =>
        el('div', {
          key: i,
          style: {
            display: 'grid', gridTemplateColumns: 'auto 1fr 1fr auto auto auto',
            gap: '8px', alignItems: 'center', padding: '10px 12px',
            background: '#f8f9f9', borderRadius: '4px', marginBottom: '6px', border: '1px solid #e0e0e0',
          }
        },
          el('div', { style: { display: 'flex', flexDirection: 'column', gap: '3px', paddingTop: '20px' } },
            el('button', { type: 'button', style: btnStyle(i === 0), disabled: i === 0, onClick: () => moveNav(i, -1) }, '↑'),
            el('button', { type: 'button', style: btnStyle(i === attributes.navItems.length - 1), disabled: i === attributes.navItems.length - 1, onClick: () => moveNav(i, 1) }, '↓')
          ),
          el(TextControl, { label: 'Label', value: item.label, onChange: v => updateNav(i, 'label', v) }),
          el(TextControl, { label: 'URL',   value: item.url,   onChange: v => updateNav(i, 'url',   v) }),
          el('div', { style: { paddingTop: '24px' } },
            el(ToggleControl, { label: 'New tab', checked: !!item.newTab, onChange: v => updateNav(i, 'newTab', v) })
          ),
          el('div', { style: { paddingTop: '20px' } },
            el(Button, { isDestructive: true, variant: 'link', onClick: () => removeNav(i) }, '✕')
          )
        )
      );

      /* ── Social items ── */
      const socialEls = attributes.socials.map((s, i) =>
        el('div', {
          key: i,
          style: { marginBottom: '10px', background: '#f8f9f9', padding: '14px', borderRadius: '4px', border: '1px solid #ddd' }
        },
          el('div', { style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '10px' } },
            el('strong', { style: { fontSize: '13px' } }, `Social ${i + 1}`),
            el(Button, { isDestructive: true, variant: 'link', onClick: () => removeSocial(i) }, '✕ Remove')
          ),
          el('div', { style: { display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '10px' } },
            el(SelectControl, {
              label: 'Platform',
              value: s.platform || 'instagram',
              options: platformOptions,
              onChange: v => updateSocial(i, 'platform', v)
            }),
            el(TextControl, { label: 'Display Label', value: s.label,  onChange: v => updateSocial(i, 'label',  v) }),
            el(TextControl, { label: 'Handle (e.g. @studio.glimlach)', value: s.handle, onChange: v => updateSocial(i, 'handle', v) }),
            el(TextControl, { label: 'URL',   value: s.url,    onChange: v => updateSocial(i, 'url',    v) })
          )
        )
      );

      return el('div', null,
        el(ColorPanel, {
          backgroundColor: attributes.backgroundColor,
          textColor: attributes.textColor,
          onChangeBackground: v => setAttributes({ backgroundColor: v }),
          onChangeText: v => setAttributes({ textColor: v }),
        }),
        el(TypographyPanel, {
          fontFamily: attributes.fontFamily,
          fontSize: attributes.fontSize,
          onChangeFontFamily: v => setAttributes({ fontFamily: v }),
          onChangeFontSize: v => setAttributes({ fontSize: v }),
        }),
        el(BlockEditorForm, { title: 'Site Footer' },

          el('p', { style: { color: '#666', marginBottom: '20px', fontStyle: 'italic' } },
            'This block controls the site footer. All sections are fully editable here.'
          ),

          // ── Studio identity
          el(FormField, null,
            el('p', { style: { fontWeight: '600', fontSize: '12px', textTransform: 'uppercase', letterSpacing: '0.1em', color: '#555', marginBottom: '12px' } }, 'Studio Identity'),
            el('div', { style: { display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '12px' } },
              el(TextControl, { label: 'Studio Name',   value: attributes.studioName,  onChange: v => setAttributes({ studioName:  v }) }),
              el(TextControl, { label: 'Script Name',   value: attributes.scriptName,  onChange: v => setAttributes({ scriptName:  v }) }),
            ),
            el(TextareaControl, { label: 'Tagline', value: attributes.tagline, onChange: v => setAttributes({ tagline: v }) })
          ),

          // ── Contact
          el(FormField, null,
            el('p', { style: { fontWeight: '600', fontSize: '12px', textTransform: 'uppercase', letterSpacing: '0.1em', color: '#555', marginBottom: '12px' } }, 'Contact'),
            el('div', { style: { display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '12px' } },
              el(TextControl, { label: 'Email', value: attributes.email, onChange: v => setAttributes({ email: v }) }),
              el(TextControl, { label: 'Phone', value: attributes.phone, onChange: v => setAttributes({ phone: v }) }),
            )
          ),

          // ── Location
          el(FormField, null,
            el('p', { style: { fontWeight: '600', fontSize: '12px', textTransform: 'uppercase', letterSpacing: '0.1em', color: '#555', marginBottom: '12px' } }, 'Location'),
            el('div', { style: { display: 'grid', gridTemplateColumns: '1fr 1fr 1fr 1fr', gap: '12px' } },
              el(TextControl, { label: 'Street',  value: attributes.street,  onChange: v => setAttributes({ street:  v }) }),
              el(TextControl, { label: 'Zip',     value: attributes.zip,     onChange: v => setAttributes({ zip:     v }) }),
              el(TextControl, { label: 'City',    value: attributes.city,    onChange: v => setAttributes({ city:    v }) }),
              el(TextControl, { label: 'Country', value: attributes.country, onChange: v => setAttributes({ country: v }) }),
            )
          ),

          // ── Navigation
          el(FormField, null,
            el('p', { style: { fontWeight: '600', fontSize: '12px', textTransform: 'uppercase', letterSpacing: '0.1em', color: '#555', marginBottom: '4px' } }, 'Navigation Links'),
            el('p', { style: { fontSize: '11px', color: '#999', marginBottom: '12px' } }, 'Use ↑ ↓ to reorder links.'),
            ...navEls,
            el(Button, {
              isSecondary: true, style: { marginTop: '8px' },
              onClick: () => setAttributes({ navItems: [...attributes.navItems, { label: 'Nieuwe pagina', url: '#', newTab: false }] })
            }, '+ Add link')
          ),

          // ── Socials
          el(FormField, null,
            el('p', { style: { fontWeight: '600', fontSize: '12px', textTransform: 'uppercase', letterSpacing: '0.1em', color: '#555', marginBottom: '12px' } }, 'Social Media'),
            ...socialEls,
            el(Button, {
              isSecondary: true, style: { marginTop: '8px' },
              onClick: () => setAttributes({ socials: [...attributes.socials, { platform: 'instagram', label: 'Instagram', handle: '@handle', url: 'https://instagram.com/' }] })
            }, '+ Add social')
          ),

          // ── Column labels
          el(FormField, null,
            el('p', { style: { fontWeight: '600', fontSize: '12px', textTransform: 'uppercase', letterSpacing: '0.1em', color: '#555', marginBottom: '12px' } }, 'Column Labels'),
            el('div', { style: { display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '12px' } },
              el(TextControl, { label: 'Menu column', value: attributes.menuLabel, onChange: v => setAttributes({ menuLabel: v }) }),
              el(TextControl, { label: 'Contact column', value: attributes.contactLabel, onChange: v => setAttributes({ contactLabel: v }) }),
              el(TextControl, { label: 'Location column', value: attributes.locationLabel, onChange: v => setAttributes({ locationLabel: v }) }),
              el(TextControl, { label: 'Socials column', value: attributes.socialsLabel, onChange: v => setAttributes({ socialsLabel: v }) }),
            )
          ),

          // ── Copy bar
          el(FormField, null,
            el('p', { style: { fontWeight: '600', fontSize: '12px', textTransform: 'uppercase', letterSpacing: '0.1em', color: '#555', marginBottom: '12px' } }, 'Copyright Bar'),
            el('div', { style: { display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '12px' } },
              el(TextControl, { label: 'KvK / Legal', value: attributes.kvk,         onChange: v => setAttributes({ kvk:         v }) }),
              el(TextControl, { label: 'Tagline',      value: attributes.copyTagline, onChange: v => setAttributes({ copyTagline: v }) }),
            )
          )
        )
      );
    },
    save: () => null
  });


  // ── Blog Post (Single article page) ──────────────────────────────────────
  registerBlockType('sg/blog-post', {
    title: 'Blog Post — Artikel', icon: 'media-document', category: 'theme',
    description: 'Volledig configureerbaar blog artikel: headerfoto met titel, tekst, quotes en foto\'s in elke volgorde en "Verder lezen".',
    attributes: blockAttributes['sg/blog-post'],
    edit: ({ attributes, setAttributes }) => {

      // ── Content block helpers ────────────────────────────────────────────
      // Older articles have single 'image' blocks and a separate closing gallery;
      // they show up here as movable photo blocks (same rule as sg_article_blocks in PHP).
      const photosBlock = (images, columns) => ({ type: 'photos', images, columns, ratio: 'original' });
      const oldGallery = attributes.galleryImages.filter(img => img.id || img.url);
      const blocks = [
        ...(attributes.contentBlocks || []).map(b => b.type === 'image'
          ? photosBlock(b.imageId || b.imageUrl ? [{ id: b.imageId, url: b.imageUrl, caption: b.caption }] : [], 1)
          : b),
        ...(oldGallery.length ? [photosBlock(oldGallery, 2)] : []),
      ];
      const setBlocks = (next) => setAttributes({ contentBlocks: next, galleryImages: [] });

      const addBlock = (type) => setBlocks([...blocks, type === 'photos' ? photosBlock([], 2) : { type, text: '' }]);
      const updateBlock = (i, patch) => setBlocks(blocks.map((b, j) => j === i ? { ...b, ...patch } : b));

      const removeBlock = (i) => setBlocks(blocks.filter((_, j) => j !== i));

      const moveBlock = (i, dir) => {
        const b = [...blocks];
        const t = i + dir;
        if (t < 0 || t >= b.length) return;
        [b[i], b[t]] = [b[t], b[i]];
        setBlocks(b);
      };

      // ── Render content block rows ────────────────────────────────────────
      const blockTypeMeta = {
        paragraph: { color: '#e8f4ff', label: '¶ Alinea',     badge: '#0073aa', badgeBg: '#d0eafb' },
        quote:     { color: '#fff8e8', label: '❝ Quote',      badge: '#b87d00', badgeBg: '#fff3cd' },
        heading:   { color: '#f6f0ff', label: 'Tussenkop',    badge: '#6b3fa0', badgeBg: '#e6d9f7' },
        photos:    { color: '#f0f8ee', label: '🖼 Foto\'s',    badge: '#2d7a44', badgeBg: '#d4edda' },
      };

      const blockEls = blocks.map((block, i) => {
        const meta = blockTypeMeta[block.type] || blockTypeMeta.paragraph;
        const headerRow = el('div', { style: { display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '8px' } },
          el('span', {
            style: {
              fontSize: '10px', fontWeight: '700', letterSpacing: '0.12em',
              textTransform: 'uppercase', color: meta.badge,
              background: meta.badgeBg, padding: '2px 8px', borderRadius: '999px',
            }
          }, meta.label),
          el('button', {
            type: 'button', title: 'Omhoog', disabled: i === 0, onClick: () => moveBlock(i, -1),
            style: { border: '1px solid #ddd', borderRadius: '3px', background: '#fff', padding: '2px 6px', fontSize: '11px', cursor: i === 0 ? 'default' : 'pointer', color: i === 0 ? '#ccc' : '#555' }
          }, '↑'),
          el('button', {
            type: 'button', title: 'Omlaag', disabled: i === blocks.length - 1, onClick: () => moveBlock(i, 1),
            style: { border: '1px solid #ddd', borderRadius: '3px', background: '#fff', padding: '2px 6px', fontSize: '11px', cursor: i === blocks.length - 1 ? 'default' : 'pointer', color: i === blocks.length - 1 ? '#ccc' : '#555' }
          }, '↓'),
          el('button', {
            type: 'button', title: 'Verwijder', onClick: () => removeBlock(i),
            style: { marginLeft: 'auto', border: 'none', background: 'none', color: '#c00', cursor: 'pointer', fontSize: '14px', lineHeight: 1 }
          }, '✕')
        );

        let inputEl;
        if (block.type === 'photos') {
          inputEl = el('div', null,
            el(GalleryField, {
              label: 'Foto\'s',
              value: block.images,
              onChange: images => updateBlock(i, { images }),
              captions: true,
            }),
            Row(
              el(SelectControl, {
                label: 'Foto\'s naast elkaar',
                value: String(block.columns),
                options: ['1', '2', '3', '4'].map(n => ({ label: n, value: n })),
                onChange: v => updateBlock(i, { columns: parseInt(v, 10) }),
              }),
              el(SelectControl, {
                label: 'Vorm',
                value: block.ratio,
                options: [
                  { label: 'Origineel (niet bijgesneden)', value: 'original' },
                  { label: 'Liggend', value: 'landscape' },
                  { label: 'Staand', value: 'portrait' },
                  { label: 'Vierkant', value: 'square' },
                ],
                onChange: v => updateBlock(i, { ratio: v }),
              })
            )
          );
        } else if (block.type === 'quote') {
          inputEl = el(TextareaControl, {
            value: block.text || '',
            onChange: text => updateBlock(i, { text }),
            rows: 2,
            placeholder: 'Typ een mooie zin die opvalt...',
          });
        } else if (block.type === 'heading') {
          inputEl = el(TextControl, {
            value: block.text || '',
            onChange: text => updateBlock(i, { text }),
            placeholder: 'Typ een tussenkop...',
          });
        } else {
          inputEl = el(WysiwygField, {
            label: 'Tekst',
            // Text from before this field had formatting uses plain line breaks.
            value: /<\w/.test(block.text) ? block.text : (block.text || '').replace(/\n/g, '<br>'),
            onChange: text => updateBlock(i, { text }),
            placeholder: 'Typ hier de alineatekst...',
          });
        }

        return el('div', {
          key: i,
          style: { background: meta.color, border: '1px solid #dde', borderRadius: '4px', padding: '10px 12px', marginBottom: '8px' }
        }, headerRow, inputEl);
      });

      return el('div', null,
        el(ColorPanel, {
          backgroundColor: attributes.backgroundColor,
          textColor:       attributes.textColor,
          onChangeBackground: v => setAttributes({ backgroundColor: v }),
          onChangeText:       v => setAttributes({ textColor: v }),
        }),
        el(TypographyPanel, {
          fontFamily: attributes.fontFamily,
          fontSize: attributes.fontSize,
          onChangeFontFamily: v => setAttributes({ fontFamily: v }),
          onChangeFontSize: v => setAttributes({ fontSize: v }),
        }),
        el(QuotePanel, {
          fontFamily: attributes.quoteFontFamily,
          fontSize: attributes.quoteFontSize,
          color: attributes.quoteColor,
          onChangeFontFamily: v => setAttributes({ quoteFontFamily: v }),
          onChangeFontSize: v => setAttributes({ quoteFontSize: v }),
          onChangeColor: v => setAttributes({ quoteColor: v }),
        }),
        el(BlockEditorForm, { title: 'Blog Post — Artikel' },

          // ── Meta
          el(FormField, null,
            el('p', { style: { fontWeight: '600', fontSize: '12px', textTransform: 'uppercase', letterSpacing: '0.1em', color: '#555', marginBottom: '12px' } }, 'Navigatie & meta'),
            el('div', { style: { display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '12px' } },
              el(TextControl, { label: 'Terug-URL', value: attributes.backUrl, onChange: v => setAttributes({ backUrl: v }) }),
              el(TextControl, { label: 'Terug-label', value: attributes.backLabel, onChange: v => setAttributes({ backLabel: v }) }),
              el(TextControl, { label: 'Categorie', value: attributes.category, onChange: v => setAttributes({ category: v }) }),
              el(TextControl, { label: 'Datum', value: attributes.date, onChange: v => setAttributes({ date: v }), placeholder: 'Leeg = publicatiedatum', help: 'Laat leeg om de publicatiedatum van de pagina te tonen.' }),
            )
          ),

          // ── Hero text
          el(WysiwygField, { label: 'Titel', value: attributes.title, onChange: v => setAttributes({ title: v }) }),
          el(WysiwygField, { label: 'Inleiding / Excerpt', value: attributes.excerpt, onChange: v => setAttributes({ excerpt: v }) }),

          // ── Feature image
          el(FormField, null,
            el(ImageSelect, {
              label: 'Headerfoto (de titel komt eroverheen)',
              value: { id: attributes.featureImageId, url: attributes.featureImageUrl },
              onChange: m => setAttributes({ featureImageId: m.id, featureImageUrl: m.url }),
            })
          ),

          // ── Mixed content blocks
          el(FormField, null,
            el('p', { style: { fontWeight: '600', fontSize: '12px', textTransform: 'uppercase', letterSpacing: '0.1em', color: '#555', marginBottom: '4px' } }, 'Artikel inhoud'),
            el('p', { style: { fontSize: '11px', color: '#999', marginBottom: '12px' } }, 'Mix alinea\'s, tussenkoppen, quotes en foto\'s in elke gewenste volgorde. Met ↑ en ↓ verplaats je een onderdeel. Selecteer een stuk tekst om het vet of cursief te maken, of om er een link van te maken.'),
            ...blockEls,
            el('div', { style: { display: 'flex', gap: '6px', marginTop: '12px' } },
              el(Button, { isSecondary: true, onClick: () => addBlock('paragraph'), style: { flex: 1 } }, '+ Alinea'),
              el(Button, { isSecondary: true, onClick: () => addBlock('quote'),     style: { flex: 1, borderColor: '#b87d00', color: '#b87d00' } }, '❝ Quote'),
              el(Button, { isSecondary: true, onClick: () => addBlock('heading'),   style: { flex: 1, borderColor: '#6b3fa0', color: '#6b3fa0' } }, '+ Tussenkop'),
              el(Button, { isSecondary: true, onClick: () => addBlock('photos'),    style: { flex: 1, borderColor: '#2d7a44', color: '#2d7a44' } }, '🖼 Foto\'s')
            )
          ),

          // ── Verder lezen
          el(FormField, null,
            el('p', { style: { fontWeight: '600', fontSize: '12px', textTransform: 'uppercase', letterSpacing: '0.1em', color: '#555', marginBottom: '4px' } }, 'Verder lezen'),
            el('p', { style: { fontSize: '11px', color: '#999', marginBottom: '12px', lineHeight: '1.5' } },
              '📁 Maak in WordPress Pages > Tags een "Blog Map" aan (bijv. slug: blogposts). Tag elke blogpagina ermee. Vul hieronder die slug in.'
            ),
            el(TextControl, {
              label: 'Blog Map slug',
              value: attributes.relatedFolderSlug,
              onChange: v => setAttributes({ relatedFolderSlug: v }),
              help: 'Bijv. "blogposts". Pagina\'s met deze tag verschijnen als "Verder lezen" suggesties.',
              placeholder: 'blogposts'
            }),
            el(TextControl, { label: 'Eyebrow', value: attributes.relatedEyebrow, onChange: v => setAttributes({ relatedEyebrow: v }) }),
            el(WysiwygField, { label: 'Titel', value: attributes.relatedHeading, onChange: v => setAttributes({ relatedHeading: v }) }),
            el(TextControl, { label: 'Linktekst onder elk bericht', value: attributes.relatedReadText, onChange: v => setAttributes({ relatedReadText: v }) })
          )
        )
      );
    },
    save: () => null
  });

});


// ─────────────────────────────────────────────────────────────────────────
// SEO panel in the page sidebar (meta registered in app/seo.php).
// Empty fields fall back to the page's intro / hero image, then to the
// site-wide defaults under Instellingen → Algemeen.
// ─────────────────────────────────────────────────────────────────────────
const SeoPanel = () => {
  const meta = useSelect(select => select('core/editor').getEditedPostAttribute('meta') || {}, []);
  const { editPost } = useDispatch('core/editor');
  const setMeta = patch => editPost({ meta: { ...meta, ...patch } });
  const description = meta._sg_seo_description || '';
  const imageId = meta._sg_seo_image || 0;
  const image = useSelect(select => imageId ? select('core').getMedia(imageId) : null, [imageId]);
  const length = description.length;

  return el(PluginDocumentSettingPanel, { name: 'sg-seo', title: 'SEO & delen' },
    el(TextareaControl, {
      label: 'Omschrijving voor Google en bij delen',
      value: description,
      onChange: v => setMeta({ _sg_seo_description: v }),
      help: `${length} tekens · ideaal 120–155. Leeg = de inleiding van de pagina wordt gebruikt.`,
      rows: 4,
    }),
    el('p', { style: { margin: '12px 0 6px', fontWeight: 500 } }, 'Afbeelding bij delen'),
    image && el('img', { src: image.media_details?.sizes?.medium?.source_url || image.source_url, style: { maxWidth: '100%', marginBottom: 8, borderRadius: 2 } }),
    el(MediaUploadCheck, null,
      el(MediaUpload, {
        allowedTypes: ['image'],
        value: imageId,
        onSelect: media => setMeta({ _sg_seo_image: media.id }),
        render: ({ open }) => el('div', { style: { display: 'flex', gap: 8 } },
          el(Button, { variant: 'secondary', onClick: open }, imageId ? 'Vervangen' : 'Kies afbeelding'),
          imageId ? el(Button, { variant: 'link', isDestructive: true, onClick: () => setMeta({ _sg_seo_image: 0 }) }, 'Verwijderen') : null
        ),
      })
    ),
    el('p', { style: { color: '#757575', fontSize: 12, marginTop: 8 } }, 'Leeg = de hero- of uitgelichte foto van deze pagina. Liefst liggend, minstens 1200×630.')
  );
};

registerPlugin('sg-seo', { render: SeoPanel });

export type CommunityVisualFontId =
    | 'jakarta' | 'lora' | 'manrope' | 'dm-sans' | 'fraunces' | 'caveat' | 'playfair-display'
    | 'inter' | 'poppins' | 'montserrat' | 'outfit' | 'urbanist' | 'sora' | 'cormorant-garamond'
    | 'anton' | 'bebas-neue' | 'oswald' | 'dancing-script' | 'pacifico' | 'comfortaa' | 'fredoka'
    | 'righteous' | 'roboto' | 'open-sans' | 'merriweather' | 'libre-baskerville' | 'cinzel';

export type CommunityFontCategory =
    | 'Modern' | 'Minimalist' | 'Elegant' | 'Bold' | 'Handwritten'
    | 'Creative' | 'Professional' | 'Editorial' | 'Legacy';

export type CommunityVisualFont = {
    id: CommunityVisualFontId;
    name: string;
    family: string;
    category: CommunityFontCategory;
    weights: readonly number[];
    styles: readonly ('normal' | 'italic')[];
    subsets: readonly string[];
    variable: boolean;
    license: 'OFL-1.1';
    legacy?: boolean;
};

const latin = ['latin', 'latin-ext'] as const;

export const communityVisualFonts: readonly CommunityVisualFont[] = [
    { id: 'inter', name: 'Inter', family: 'Inter Variable', category: 'Modern', weights: [100, 200, 300, 400, 500, 600, 700, 800, 900], styles: ['normal', 'italic'], subsets: ['cyrillic', 'cyrillic-ext', 'greek', 'greek-ext', ...latin, 'vietnamese'], variable: true, license: 'OFL-1.1' },
    { id: 'poppins', name: 'Poppins', family: 'Poppins', category: 'Modern', weights: [100, 200, 300, 400, 500, 600, 700, 800, 900], styles: ['normal', 'italic'], subsets: ['devanagari', ...latin], variable: false, license: 'OFL-1.1' },
    { id: 'montserrat', name: 'Montserrat', family: 'Montserrat Variable', category: 'Modern', weights: [100, 200, 300, 400, 500, 600, 700, 800, 900], styles: ['normal', 'italic'], subsets: ['cyrillic', 'cyrillic-ext', ...latin, 'vietnamese'], variable: true, license: 'OFL-1.1' },
    { id: 'manrope', name: 'Manrope', family: 'Manrope Variable', category: 'Modern', weights: [200, 300, 400, 500, 600, 700, 800], styles: ['normal'], subsets: ['cyrillic', 'cyrillic-ext', 'greek', ...latin, 'vietnamese'], variable: true, license: 'OFL-1.1' },

    { id: 'dm-sans', name: 'DM Sans', family: 'DM Sans Variable', category: 'Minimalist', weights: [100, 200, 300, 400, 500, 600, 700, 800, 900], styles: ['normal', 'italic'], subsets: latin, variable: true, license: 'OFL-1.1' },
    { id: 'outfit', name: 'Outfit', family: 'Outfit Variable', category: 'Minimalist', weights: [100, 200, 300, 400, 500, 600, 700, 800, 900], styles: ['normal'], subsets: latin, variable: true, license: 'OFL-1.1' },
    { id: 'urbanist', name: 'Urbanist', family: 'Urbanist Variable', category: 'Minimalist', weights: [100, 200, 300, 400, 500, 600, 700, 800, 900], styles: ['normal', 'italic'], subsets: latin, variable: true, license: 'OFL-1.1' },
    { id: 'sora', name: 'Sora', family: 'Sora Variable', category: 'Minimalist', weights: [100, 200, 300, 400, 500, 600, 700, 800], styles: ['normal'], subsets: latin, variable: true, license: 'OFL-1.1' },

    { id: 'playfair-display', name: 'Playfair Display', family: 'Playfair Display Variable', category: 'Elegant', weights: [400, 500, 600, 700, 800, 900], styles: ['normal', 'italic'], subsets: ['cyrillic', ...latin, 'vietnamese'], variable: true, license: 'OFL-1.1' },
    { id: 'cormorant-garamond', name: 'Cormorant Garamond', family: 'Cormorant Garamond Variable', category: 'Elegant', weights: [300, 400, 500, 600, 700], styles: ['normal', 'italic'], subsets: ['cyrillic', 'cyrillic-ext', ...latin, 'vietnamese'], variable: true, license: 'OFL-1.1' },
    { id: 'lora', name: 'Lora', family: 'Lora Variable', category: 'Elegant', weights: [400, 500, 600, 700], styles: ['normal', 'italic'], subsets: ['cyrillic', 'cyrillic-ext', 'greek', ...latin, 'math', 'symbols', 'vietnamese'], variable: true, license: 'OFL-1.1' },

    { id: 'anton', name: 'Anton', family: 'Anton', category: 'Bold', weights: [400], styles: ['normal'], subsets: [...latin, 'vietnamese'], variable: false, license: 'OFL-1.1' },
    { id: 'bebas-neue', name: 'Bebas Neue', family: 'Bebas Neue', category: 'Bold', weights: [400], styles: ['normal'], subsets: latin, variable: false, license: 'OFL-1.1' },
    { id: 'oswald', name: 'Oswald', family: 'Oswald Variable', category: 'Bold', weights: [200, 300, 400, 500, 600, 700], styles: ['normal'], subsets: ['cyrillic', 'cyrillic-ext', ...latin, 'vietnamese'], variable: true, license: 'OFL-1.1' },

    { id: 'caveat', name: 'Caveat', family: 'Caveat Variable', category: 'Handwritten', weights: [400, 500, 600, 700], styles: ['normal'], subsets: ['cyrillic', 'cyrillic-ext', ...latin], variable: true, license: 'OFL-1.1' },
    { id: 'dancing-script', name: 'Dancing Script', family: 'Dancing Script Variable', category: 'Handwritten', weights: [400, 500, 600, 700], styles: ['normal'], subsets: [...latin, 'vietnamese'], variable: true, license: 'OFL-1.1' },
    { id: 'pacifico', name: 'Pacifico', family: 'Pacifico', category: 'Handwritten', weights: [400], styles: ['normal'], subsets: ['cyrillic', ...latin, 'vietnamese'], variable: false, license: 'OFL-1.1' },

    { id: 'comfortaa', name: 'Comfortaa', family: 'Comfortaa Variable', category: 'Creative', weights: [300, 400, 500, 600, 700], styles: ['normal'], subsets: ['cyrillic', 'cyrillic-ext', 'greek', ...latin, 'vietnamese'], variable: true, license: 'OFL-1.1' },
    { id: 'fredoka', name: 'Fredoka', family: 'Fredoka Variable', category: 'Creative', weights: [300, 400, 500, 600, 700], styles: ['normal'], subsets: ['hebrew', ...latin], variable: true, license: 'OFL-1.1' },
    { id: 'righteous', name: 'Righteous', family: 'Righteous', category: 'Creative', weights: [400], styles: ['normal'], subsets: latin, variable: false, license: 'OFL-1.1' },

    { id: 'jakarta', name: 'Plus Jakarta Sans', family: 'Plus Jakarta Sans Variable', category: 'Professional', weights: [200, 300, 400, 500, 600, 700, 800], styles: ['normal', 'italic'], subsets: ['cyrillic-ext', ...latin, 'vietnamese'], variable: true, license: 'OFL-1.1' },
    { id: 'roboto', name: 'Roboto', family: 'Roboto Variable', category: 'Professional', weights: [100, 200, 300, 400, 500, 600, 700, 800, 900], styles: ['normal', 'italic'], subsets: ['cyrillic', 'cyrillic-ext', 'greek', 'greek-ext', ...latin, 'math', 'symbols', 'vietnamese'], variable: true, license: 'OFL-1.1' },
    { id: 'open-sans', name: 'Open Sans', family: 'Open Sans Variable', category: 'Professional', weights: [300, 400, 500, 600, 700, 800], styles: ['normal', 'italic'], subsets: ['cyrillic', 'cyrillic-ext', 'greek', 'greek-ext', 'hebrew', ...latin, 'math', 'symbols', 'vietnamese'], variable: true, license: 'OFL-1.1' },

    { id: 'merriweather', name: 'Merriweather', family: 'Merriweather Variable', category: 'Editorial', weights: [300, 400, 500, 600, 700, 800, 900], styles: ['normal', 'italic'], subsets: ['cyrillic', 'cyrillic-ext', ...latin, 'vietnamese'], variable: true, license: 'OFL-1.1' },
    { id: 'libre-baskerville', name: 'Libre Baskerville', family: 'Libre Baskerville Variable', category: 'Editorial', weights: [400, 500, 600, 700], styles: ['normal', 'italic'], subsets: latin, variable: true, license: 'OFL-1.1' },
    { id: 'cinzel', name: 'Cinzel', family: 'Cinzel Variable', category: 'Editorial', weights: [400, 500, 600, 700, 800, 900], styles: ['normal'], subsets: latin, variable: true, license: 'OFL-1.1' },
    { id: 'fraunces', name: 'Fraunces', family: 'Fraunces Variable', category: 'Legacy', weights: [100, 200, 300, 400, 500, 600, 700, 800, 900], styles: ['normal', 'italic'], subsets: [...latin, 'vietnamese'], variable: true, license: 'OFL-1.1', legacy: true },
];

export const communityVisualFontsById = Object.fromEntries(communityVisualFonts.map(font => [font.id, font])) as Record<CommunityVisualFontId, CommunityVisualFont>;

type FontLoader = { normal: () => Promise<unknown>; italic?: () => Promise<unknown> };

const fontLoaders: Record<CommunityVisualFontId, FontLoader> = {
    inter: { normal: () => import('@fontsource-variable/inter'), italic: () => import('@fontsource-variable/inter/wght-italic.css') },
    poppins: { normal: async () => { await Promise.all([import('@fontsource/poppins/400.css'), import('@fontsource/poppins/700.css')]); }, italic: async () => { await Promise.all([import('@fontsource/poppins/400-italic.css'), import('@fontsource/poppins/700-italic.css')]); } },
    montserrat: { normal: () => import('@fontsource-variable/montserrat'), italic: () => import('@fontsource-variable/montserrat/wght-italic.css') },
    manrope: { normal: () => import('@fontsource-variable/manrope') },
    'dm-sans': { normal: () => import('@fontsource-variable/dm-sans'), italic: () => import('@fontsource-variable/dm-sans/wght-italic.css') },
    outfit: { normal: () => import('@fontsource-variable/outfit') },
    urbanist: { normal: () => import('@fontsource-variable/urbanist'), italic: () => import('@fontsource-variable/urbanist/wght-italic.css') },
    sora: { normal: () => import('@fontsource-variable/sora') },
    'playfair-display': { normal: () => import('@fontsource-variable/playfair-display'), italic: () => import('@fontsource-variable/playfair-display/wght-italic.css') },
    'cormorant-garamond': { normal: () => import('@fontsource-variable/cormorant-garamond'), italic: () => import('@fontsource-variable/cormorant-garamond/wght-italic.css') },
    lora: { normal: () => import('@fontsource-variable/lora'), italic: () => import('@fontsource-variable/lora/wght-italic.css') },
    anton: { normal: () => import('@fontsource/anton/400.css') },
    'bebas-neue': { normal: () => import('@fontsource/bebas-neue/400.css') },
    oswald: { normal: () => import('@fontsource-variable/oswald') },
    caveat: { normal: () => import('@fontsource-variable/caveat') },
    'dancing-script': { normal: () => import('@fontsource-variable/dancing-script') },
    pacifico: { normal: () => import('@fontsource/pacifico/400.css') },
    comfortaa: { normal: () => import('@fontsource-variable/comfortaa') },
    fredoka: { normal: () => import('@fontsource-variable/fredoka') },
    righteous: { normal: () => import('@fontsource/righteous/400.css') },
    jakarta: { normal: () => import('@fontsource-variable/plus-jakarta-sans'), italic: () => import('@fontsource-variable/plus-jakarta-sans/wght-italic.css') },
    roboto: { normal: () => import('@fontsource-variable/roboto'), italic: () => import('@fontsource-variable/roboto/wght-italic.css') },
    'open-sans': { normal: () => import('@fontsource-variable/open-sans'), italic: () => import('@fontsource-variable/open-sans/wght-italic.css') },
    merriweather: { normal: () => import('@fontsource-variable/merriweather'), italic: () => import('@fontsource-variable/merriweather/wght-italic.css') },
    'libre-baskerville': { normal: () => import('@fontsource-variable/libre-baskerville'), italic: () => import('@fontsource-variable/libre-baskerville/wght-italic.css') },
    cinzel: { normal: () => import('@fontsource-variable/cinzel') },
    fraunces: { normal: () => import('@fontsource-variable/fraunces'), italic: () => import('@fontsource-variable/fraunces/wght-italic.css') },
};

const loadedFonts = new Map<string, Promise<void>>();

export async function loadCommunityVisualFont(id: CommunityVisualFontId, italic = false): Promise<void> {
    const font = communityVisualFontsById[id];
    if (italic && !font.styles.includes('italic')) {
        throw new Error(`${font.name} does not include an italic style.`);
    }

    const style = italic ? 'italic' : 'normal';
    const key = `${id}:${style}`;
    let loading = loadedFonts.get(key);
    if (!loading) {
        loading = (async () => {
            const loader = italic ? fontLoaders[id].italic : fontLoaders[id].normal;
            if (!loader) throw new Error(`${font.name} does not include an italic style.`);
            await loader();
            if (typeof document === 'undefined') return;
            const weight = font.weights.includes(400) ? 400 : font.weights[0];
            const descriptor = `${italic ? 'italic ' : ''}${weight} 16px "${font.family}"`;
            const faces = await document.fonts.load(descriptor, 'MAGIREM 123 café');
            if (!faces.some(face => face.family === font.family)) {
                throw new Error(`${font.name} could not be loaded for this composition.`);
            }
        })();
        loadedFonts.set(key, loading);
    }
    try {
        await loading;
    } catch (error) {
        loadedFonts.delete(key);
        throw error;
    }
}

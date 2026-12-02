import React, { FormEvent, useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import * as Dialog from '@radix-ui/react-dialog';
import * as Popover from '@radix-ui/react-popover';
import { motion, useReducedMotion } from 'framer-motion';
import Uppy from '@uppy/core';
import Dashboard from '@uppy/react/dashboard';
import DashboardModal from '@uppy/react/dashboard-modal';
import { Group as KonvaGroup, Image as KonvaImage, Layer as KonvaLayer, Line as KonvaLine, Rect as KonvaRect, Stage as KonvaStage, Text as KonvaText, Transformer as KonvaTransformer } from 'react-konva';
import Konva from 'konva';
import { EditorContent, useEditor } from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import { TextStyleKit } from '@tiptap/extension-text-style';
import TextAlign from '@tiptap/extension-text-align';
import RemovePostDialog from './community-remove-dialog';
import {
    ALargeSmall, AlignCenter, AlignLeft, AlignRight, ArrowUpRight, Bold, Brain, BookOpen, Brush, CaseSensitive, Check, ChevronDown, ChevronRight, CircleHelp, Eye, FileImage,
    Flag, Heart, HeartHandshake, Heading2, ImagePlus, Italic, Layers, Lightbulb, List, ListOrdered, LoaderCircle, Lock,
    Ear, EyeOff, MessageCircle, MoreHorizontal, Palette, Pencil, Pin, Plus, Redo2, RotateCcw, Search, Send, ShieldCheck,
    Highlighter, SlidersHorizontal, Smile, Sparkles, Sprout, Strikethrough, ThumbsUp, Trash2, Underline, Undo2, Users, Video, X, ChevronLeft,
} from 'lucide-react';
import { communityVisualFonts, communityVisualFontsById, loadCommunityVisualFont, type CommunityVisualFontId } from './community-fonts';
import '@uppy/core/css/style.min.css';
import '@uppy/dashboard/css/style.min.css';
import '@uppy/react/css/style.css';
import '@fontsource-variable/plus-jakarta-sans';
import '@fontsource-variable/lora';
import '@fontsource-variable/manrope';
import '@fontsource-variable/dm-sans';
import '@fontsource-variable/fraunces';
import '@fontsource-variable/caveat';
import '@fontsource-variable/playfair-display';
import '../css/community-react.css';
import '../css/community-responsive.css';
import '../css/community-composer.css';

type Reaction = 'like' | 'heart' | 'support' | 'heard' | 'helpful' | 'encouragement';
type Category = { key: string; label: string; icon: string };
type Comment = { id: number; content: string; created_at: string | null; author: { name: string; role_label: string | null }; can_edit: boolean; can_delete: boolean; replies?: Comment[] };
type RichMark = { type: 'bold' | 'italic' | 'strike' | 'code' } | { type: 'textStyle'; attrs?: { fontFamily?: string; fontSize?: string; color?: string } };
type RichNode = { type: string; text?: string; attrs?: { level?: number; textAlign?: 'left' | 'center' | 'right'; start?: number; type?: string }; marks?: RichMark[]; content?: RichNode[] };
type PostStyle = { background: 'canvas' | 'sage-grid' | 'sunrise-wash' | 'forest-dots' | 'lavender-wave'; font: 'jakarta' | 'lora' | 'manrope' | 'dm-sans' | 'fraunces' | 'caveat' | 'playfair-display'; size: 'compact' | 'standard' | 'display' };
type CanvasLayer = {
    id: string; type: 'image' | 'text' | 'sticker' | 'draw'; x: number; y: number; width: number; height: number; rotation: number; opacity: number;
    text?: string; font?: CommunityVisualFontId; font_size?: number; color?: string; bold?: boolean; italic?: boolean; align?: 'left' | 'center' | 'right'; background_color?: string | null; emoji?: string;
    effect?: 'none' | 'mono' | 'warm'; points?: number[]; stroke?: string; stroke_width?: number; draw_style?: 'pencil' | 'brush' | 'marker';
};
type VisualComposition = { version: 2; width: 1080; height: 1350; background: string; layers: CanvasLayer[] };
function layerPositionForCenter(centerX: number, centerY: number, width: number, height: number, rotation: number): { x: number; y: number } {
    const radians = rotation * Math.PI / 180;
    return {
        x: centerX - Math.cos(radians) * width / 2 + Math.sin(radians) * height / 2,
        y: centerY - Math.sin(radians) * width / 2 - Math.cos(radians) * height / 2,
    };
}
function layerCenter(layer: Pick<CanvasLayer, 'x' | 'y' | 'width' | 'height' | 'rotation'>): { x: number; y: number } {
    const radians = layer.rotation * Math.PI / 180;
    return { x: layer.x + Math.cos(radians) * layer.width / 2 - Math.sin(radians) * layer.height / 2, y: layer.y + Math.sin(radians) * layer.width / 2 + Math.cos(radians) * layer.height / 2 };
}
function keepLayerReachable(x: number, y: number, width: number, height: number, rotation: number, canvasWidth: number, canvasHeight: number): { x: number; y: number } {
    const radians = rotation * Math.PI / 180; const cosine = Math.cos(radians); const sine = Math.sin(radians);
    const centerX = x + cosine * width / 2 - sine * height / 2; const centerY = y + sine * width / 2 + cosine * height / 2;
    const halfWidth = (Math.abs(cosine) * width + Math.abs(sine) * height) / 2; const halfHeight = (Math.abs(sine) * width + Math.abs(cosine) * height) / 2;
    const boundedX = Math.max(32 - halfWidth, Math.min(canvasWidth - 32 + halfWidth, centerX));
    const boundedY = Math.max(32 - halfHeight, Math.min(canvasHeight - 32 + halfHeight, centerY));
    return { x: boundedX - cosine * width / 2 + sine * height / 2, y: boundedY - sine * width / 2 - cosine * height / 2 };
}
type Post = {
    id: number; title: string | null; message: string; category: string; category_label: string; category_icon: string;
    support_label: string | null; post_format: 'text' | 'rich' | 'visual'; image_url: string | null;
    rich_content: RichNode | null; post_style: PostStyle | null; visual_layout: VisualComposition | Record<string, unknown> | null;
    visual_text?: string | null; composition_image_url?: string | null; source_image_url?: string | null;
    resource: { id: number; title: string; description: string | null; category: string | null; url: string } | null;
    author: { name: string; initial: string; anonymous: boolean; role_label: string | null };
    created_at: string | null; is_pinned: boolean; replies_count: number; reaction_counts: Record<Reaction, number>;
    viewer_reaction: Reaction | null; is_owner: boolean; moderation_status: string | null; is_approved: boolean | null;
    can_moderate?: boolean; can_restore?: boolean;
};
type Feed = {
    viewer: { name: string; role: string; role_label: string | null; is_student: boolean; can_interact: boolean; is_admin?: boolean; can_moderate?: boolean };
    filters: { category: string; sort: string; q: string; campus: string | null; view: 'feed' | 'mine'; status: string; moderation?: 'all' | 'needs_review' | 'hidden' | 'published' };
    categories: Category[]; campuses: string[]; posts: Post[]; my_posts: Post[];
    pagination: { current_page: number; last_page: number; total: number; has_more: boolean };
    my_pagination: { current_page: number; last_page: number; total: number; has_more: boolean };
    stats: { total?: number; total_posts?: number; by_category?: Record<string, number> };
    announcements: Post[]; shareable_resources: { id: number; title: string; description: string | null; category: string | null }[];
    urls: { post: string; report: string; delete_base: string; resource_base: string; image_base: string; reaction_base: string; comments_base: string; comment_base: string; feed: string; moderation_pin?: string; moderation_hide?: string; moderation_restore?: string };
};
type Query = Feed['filters'] & { page?: number; my_page?: number };

const reactionMeta: { key: Reaction; label: string; icon: React.ReactNode }[] = [
    { key: 'like', label: 'Like', icon: <ThumbsUp size={14} /> },
    { key: 'heart', label: 'Heart', icon: <Heart size={14} /> },
    { key: 'support', label: 'Support', icon: <Sparkles size={14} /> },
    { key: 'heard', label: 'Heard', icon: <Ear size={14} /> },
];
const reportReasons = ['harassment', 'discrimination', 'harmful', 'privacy', 'spam', 'other'];
const postStyles: PostStyle[] = [
    { background: 'canvas', font: 'jakarta', size: 'standard' },
    { background: 'sage-grid', font: 'jakarta', size: 'standard' },
    { background: 'sunrise-wash', font: 'lora', size: 'standard' },
    { background: 'forest-dots', font: 'jakarta', size: 'standard' },
    { background: 'lavender-wave', font: 'lora', size: 'standard' },
];
const fontFamilies: Record<PostStyle['font'], string> = {
    jakarta: 'Plus Jakarta Sans Variable', lora: 'Lora Variable', manrope: 'Manrope Variable',
    'dm-sans': 'DM Sans Variable', fraunces: 'Fraunces Variable', caveat: 'Caveat Variable',
    'playfair-display': 'Playfair Display Variable',
};
const fontFamilyIds = Object.fromEntries(Object.entries(fontFamilies).map(([key, value]) => [value, key])) as Record<string, PostStyle['font']>;
const visualFontFamily = (font: CommunityVisualFontId | undefined) => communityVisualFontsById[font ?? 'jakarta'].family;
async function loadCompositionFonts(layers: CanvasLayer[]): Promise<void> {
    const textLayers = layers.filter((layer): layer is CanvasLayer & { type: 'text' } => layer.type === 'text');
    const fontStyles = [...new Set(textLayers.map(layer => `${layer.font ?? 'jakarta'}:${Boolean(layer.italic)}`))];
    await Promise.all(fontStyles.map(style => {
        const [font, italic] = style.split(':') as [CommunityVisualFontId, string];
        return loadCommunityVisualFont(font, italic === 'true');
    }));
}
const textColors = ['#173e32', '#2f6b4f', '#805000', '#633f7a', '#4b5563', '#111827', '#ffffff'] as const;
const fontSizes = ['14px', '16px', '18px', '22px', '28px', '32px'] as const;
const backgroundThemes = [
    { key: 'mint', label: 'Mint', style: { background: '#dff1e4', color: '#103f32' } },
    { key: 'ivory', label: 'Ivory', style: { background: '#faf5e8', color: '#284335' } },
    { key: 'forest', label: 'Forest', style: { background: '#174836', color: '#fff' } },
    { key: 'night', label: 'Night', style: { background: '#172d39', color: '#fff' } },
    { key: 'sunrise', label: 'Sunrise', style: { background: '#f5d09a', color: '#55391e' } },
];

function csrfToken(): string {
    return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
}
async function requestJson<T>(url: string, init: RequestInit = {}): Promise<T> {
    const headers = new Headers(init.headers);
    headers.set('Accept', 'application/json');
    headers.set('X-Requested-With', 'XMLHttpRequest');
    if (!['GET', 'HEAD'].includes((init.method ?? 'GET').toUpperCase())) headers.set('X-CSRF-TOKEN', csrfToken());
    const response = await fetch(url, { credentials: 'same-origin', ...init, headers });
    const payload = await response.json().catch(() => ({}));
    if (!response.ok) {
        const first = payload?.errors ? Object.values(payload.errors).flat().at(0) : null;
        throw new Error(typeof first === 'string' ? first : (payload?.message ?? 'The Community request could not be completed.'));
    }
    return payload as T;
}
function buildFeedUrl(base: string, query: Partial<Query>): string {
    const url = new URL(base, window.location.origin);
    Object.entries(query).forEach(([key, value]) => { if (value && value !== 'all' && value !== 'feed') url.searchParams.set(key, String(value)); });
    return url.toString();
}
function relativeTime(value: string | null): string {
    if (!value) return 'Just now';
    const seconds = Math.max(0, Math.round((Date.now() - new Date(value).getTime()) / 1000));
    if (seconds < 60) return 'Just now';
    if (seconds < 3600) return `${Math.floor(seconds / 60)}m ago`;
    if (seconds < 86400) return `${Math.floor(seconds / 3600)}h ago`;
    return `${Math.floor(seconds / 86400)}d ago`;
}

function CommunityCategoryIcon({ categoryKey, size = 15 }: { categoryKey: string; size?: number }) {
    const Icon = categoryKey === 'academic' ? BookOpen
        : categoryKey === 'mental-health' ? Brain
        : categoryKey === 'relationships' ? HeartHandshake
        : categoryKey === 'motivation' ? Sprout
        : categoryKey === 'general' ? MessageCircle
        : Sparkles;
    return <Icon className="mc-category-icon" size={size} strokeWidth={1.8} aria-hidden="true" focusable="false" />;
}

function CommunityHeader({ feed, onCompose }: { feed: Feed; onCompose: () => void }) {
    return <header className="mc-page-heading"><div><p className="mc-eyebrow">MinSU community</p><h1 id="community-heading">Community Circle</h1><p>Share a thought, find support, and keep the space respectful.</p></div>{feed.viewer.can_interact && <button className="mc-button" onClick={onCompose}><Plus size={16} aria-hidden="true" />Create post</button>}</header>;
}
type CommunityTab = 'feed' | 'mine' | 'moderation';
function CommunityTabs({ feed, active, onSelect }: { feed: Feed; active: CommunityTab; onSelect: (tab: CommunityTab) => void }) {
    const tabs: { id: CommunityTab; label: string; icon: React.ReactNode }[] = [
        { id: 'feed', label: 'Community Feed', icon: <Users size={15} aria-hidden="true" /> },
        { id: 'mine', label: 'My Posts', icon: <Pencil size={15} aria-hidden="true" /> },
        ...(feed.viewer.can_moderate ? [{ id: 'moderation' as const, label: 'Moderation', icon: <ShieldCheck size={15} aria-hidden="true" /> }] : []),
    ];
    const tabRefs = useRef<Array<HTMLButtonElement | null>>([]);
    const [focusIndex, setFocusIndex] = useState(() => Math.max(0, tabs.findIndex(tab => tab.id === active)));
    useEffect(() => setFocusIndex(Math.max(0, tabs.findIndex(tab => tab.id === active))), [active]);
    const handleKeyDown = (event: React.KeyboardEvent<HTMLButtonElement>, index: number) => {
        let next = index;
        if (event.key === 'ArrowRight') next = (index + 1) % tabs.length;
        else if (event.key === 'ArrowLeft') next = (index - 1 + tabs.length) % tabs.length;
        else if (event.key === 'Home') next = 0;
        else if (event.key === 'End') next = tabs.length - 1;
        else return;
        event.preventDefault();
        setFocusIndex(next);
        tabRefs.current[next]?.focus();
    };
    return <div className="mc-tabs-wrap"><div className="mc-tabs" role="tablist" aria-label="Community views">{tabs.map((tab, index) => <button key={tab.id} ref={element => { tabRefs.current[index] = element; }} id={`community-tab-${tab.id}`} type="button" role="tab" aria-selected={active === tab.id} aria-controls="community-tab-panel" tabIndex={focusIndex === index ? 0 : -1} className="mc-tab" onClick={() => onSelect(tab.id)} onKeyDown={event => handleKeyDown(event, index)}>{tab.icon}{tab.label}</button>)}</div></div>;
}
function CommunityFilters({ feed, onQuery }: { feed: Feed; onQuery: (next: Partial<Query>) => void }) {
    const [search, setSearch] = useState(feed.filters.q);
    const [filtersOpen, setFiltersOpen] = useState(() => window.matchMedia('(min-width: 851px)').matches);
    useEffect(() => setSearch(feed.filters.q), [feed.filters.q]);
    useEffect(() => {
        const desktop = window.matchMedia('(min-width: 851px)');
        const syncBreakpoint = () => setFiltersOpen(desktop.matches);
        desktop.addEventListener('change', syncBreakpoint);
        return () => desktop.removeEventListener('change', syncBreakpoint);
    }, []);
    const submit = (event: FormEvent) => { event.preventDefault(); onQuery({ q: search, view: 'feed' }); };
    return <><form className="mc-toolbar" onSubmit={submit}><div className="mc-search"><Search aria-hidden="true" /><input aria-label="Search discussions" value={search} onChange={e => setSearch(e.target.value)} placeholder="Search discussions" /><button type="submit" className="mc-search-submit">Search</button></div><button type="button" className="mc-filter-toggle" aria-expanded={filtersOpen} aria-controls="community-filter-options" onClick={() => setFiltersOpen(open => !open)}><SlidersHorizontal size={15} aria-hidden="true" />Filters</button><div className="mc-filter-options" id="community-filter-options" hidden={!filtersOpen}><label><span>Sort by</span><select className="mc-select" value={feed.filters.sort} onChange={e => onQuery({ sort: e.target.value, view: 'feed' })}><option value="recent">Most recent</option><option value="popular">Most supported</option></select></label><label><span>Campus</span><select className="mc-select" value={feed.filters.campus ?? ''} onChange={e => onQuery({ campus: e.target.value || null, view: 'feed' })}><option value="">All campuses</option>{feed.campuses.map(c => <option key={c}>{c}</option>)}</select></label></div></form>
        <TopicFilters categories={feed.categories} selected={feed.filters.category} onSelect={category => onQuery({ category, view: 'feed' })} />
    </>;
}
function TopicFilters({ categories, selected, onSelect }: { categories: Category[]; selected: string; onSelect: (category: string) => void }) {
    const scroller = useRef<HTMLDivElement | null>(null);
    const [overflow, setOverflow] = useState({ start: false, end: false });
    useEffect(() => {
        const element = scroller.current;
        if (!element) return;
        const update = () => setOverflow({ start: element.scrollLeft > 2, end: element.scrollLeft + element.clientWidth < element.scrollWidth - 2 });
        update();
        element.addEventListener('scroll', update, { passive: true });
        const observer = new ResizeObserver(update);
        observer.observe(element);
        return () => { element.removeEventListener('scroll', update); observer.disconnect(); };
    }, [categories.length]);
    return <div className="mc-topics"><button type="button" className="mc-topic-scroll" aria-label="Show previous topics" disabled={!overflow.start} onClick={() => scroller.current?.scrollBy({ left: -220, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' })}><ChevronLeft size={17} aria-hidden="true" /></button><div className="mc-topic-row" ref={scroller} aria-label="Filter discussions by topic"><button type="button" className="mc-chip" aria-pressed={selected === 'all'} data-active={selected === 'all'} onClick={() => onSelect('all')}>All topics</button>{categories.map(category => <button type="button" key={category.key} className="mc-chip" aria-pressed={selected === category.key} data-active={selected === category.key} onClick={() => onSelect(category.key)}><CommunityCategoryIcon categoryKey={category.key} />{category.label}</button>)}</div><button type="button" className="mc-topic-scroll" aria-label="Show more topics" disabled={!overflow.end} onClick={() => scroller.current?.scrollBy({ left: 220, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' })}><ChevronRight size={17} aria-hidden="true" /></button></div>;
}
function AdminFeedControls({ feed, onModeration }: { feed: Feed; onModeration: (moderation: NonNullable<Query['moderation']>) => void }) {
    if (!feed.viewer.can_moderate) return null;
    const choices: { value: NonNullable<Query['moderation']>; label: string }[] = [
        { value: 'all', label: 'All posts' },
        { value: 'needs_review', label: 'Safety holds' },
        { value: 'hidden', label: 'Removed posts' },
        { value: 'published', label: 'Published' },
    ];
    return <section className="mc-moderation-toolbar" aria-label="Moderation filters">
        <div><strong>Moderation queue</strong><span>Review safety holds, removed posts, or the published feed.</span></div>
        <div className="mc-moderation-filters">{choices.map(choice => <button key={choice.value} type="button" className="mc-chip" data-active={(feed.filters.moderation ?? 'all') === choice.value} onClick={() => onModeration(choice.value)}>{choice.label}</button>)}<a className="mc-chip" href="/admin/community-reports">Reported content</a></div>
    </section>;
}
function PostAuthor({ post }: { post: Post }) { return <><div className="mc-avatar" aria-hidden="true">{post.author.initial}</div><div className="mc-author"><div className="mc-author-row"><strong>{post.author.name}</strong>{post.author.role_label && <span className="mc-role"><ShieldCheck size={10} /> {post.author.role_label}</span>}{post.is_pinned && <span className="mc-role"><Pin size={10} /> Pinned</span>}{post.moderation_status && post.moderation_status !== 'approved' && <span className="mc-status">{post.moderation_status}</span>}</div><time dateTime={post.created_at ?? undefined}>{relativeTime(post.created_at)}</time></div></>; }
const canvasBackgrounds: Record<string, { first: string; second: string }> = {
    mint: { first: '#e0f0e4', second: '#f7fbf7' }, ivory: { first: '#f7f0df', second: '#fffaf0' },
    forest: { first: '#164936', second: '#286c50' }, night: { first: '#172d39', second: '#304c58' }, sunrise: { first: '#f2c77f', second: '#faebd2' },
};
function useStageImage(source: string | null) {
    const [image, setImage] = useState<HTMLImageElement | null>(null);
    useEffect(() => {
        setImage(null); if (!source) return;
        let active = true; const next = new Image(); next.onload = () => { if (active) setImage(next); }; next.onerror = () => { if (active) setImage(null); }; next.src = source;
        return () => { active = false; next.onload = null; next.onerror = null; };
    }, [source]);
    return image;
}
const twemojiAssetRoot = '/assets/emoji/twemoji/64/';
function twemojiAssetUrl(emoji: string): string | null {
    const codepoints = Array.from(emoji).map(character => character.codePointAt(0)?.toString(16));
    if (!codepoints.length || codepoints.length > 16 || codepoints.some(point => !point || !/^[a-f0-9]+$/.test(point))) return null;
    return `${twemojiAssetRoot}${codepoints.join('-')}.png`;
}
const twemojiImages = new Map<string, Promise<HTMLImageElement>>();
function loadTwemojiImage(emoji: string): Promise<HTMLImageElement> {
    const src = twemojiAssetUrl(emoji);
    if (!src) return Promise.reject(new Error('unsupported-sticker'));
    const cached = twemojiImages.get(src);
    if (cached) return cached;
    const image = new Image();
    image.decoding = 'async';
    const pending = new Promise<HTMLImageElement>((resolve, reject) => {
        image.onload = () => image.naturalWidth > 0 ? resolve(image) : reject(new Error('empty-sticker-asset'));
        image.onerror = () => reject(new Error('missing-sticker-asset'));
        image.src = src;
    }).catch(error => { twemojiImages.delete(src); throw error; });
    twemojiImages.set(src, pending);
    return pending;
}
function KonvaSticker({ layer, common }: { layer: CanvasLayer; common: Record<string, any> }) {
    const [image, setImage] = useState<HTMLImageElement | null>(null);
    const [failed, setFailed] = useState(false);
    useEffect(() => {
        let active = true;
        setImage(null);
        setFailed(false);
        void loadTwemojiImage(layer.emoji ?? '').then(asset => {
            if (active) setImage(asset);
        }).catch(() => {
            if (active) setFailed(true);
        });
        return () => { active = false; };
    }, [layer.emoji]);
    if (image) return <KonvaImage {...common} image={image} />;

    // Never leave an empty selectable node: legacy/unsupported sequences get a
    // plainly labeled fallback, while new stickers are only inserted after load.
    const label = failed ? 'Sticker unavailable' : 'Loading sticker…';
    return <KonvaGroup {...common} listening={false} draggable={false}>
        <KonvaRect x={0} y={0} width={layer.width} height={layer.height} fill="#f3f6f1" stroke="#9aab9e" strokeWidth={2} cornerRadius={12} />
        <KonvaText x={6} y={layer.height / 2 - 12} width={layer.width - 12} height={24} text={label} fontSize={18} fill="#536b5d" align="center" verticalAlign="middle" />
    </KonvaGroup>;
}
function CompositionCanvas({ layout, imageUrl, editable = false, selectedId = null, editTextId = null, onSelect, onUpdate, onEditStart, onEditEnd, onEditCancel, onTextChange, drawing = false, drawColor = '#f4c84e', drawWidth = 18, onDraw }: {
    layout: VisualComposition; imageUrl: string | null; editable?: boolean; selectedId?: string | null;
    editTextId?: string | null;
    onSelect?: (id: string | null) => void; onUpdate?: (id: string, patch: Partial<CanvasLayer>) => void;
    onEditStart?: (id: string) => void; onEditEnd?: () => void; onEditCancel?: (id: string) => void;
    onTextChange?: (id: string, text: string) => void;
    drawing?: boolean; drawColor?: string; drawWidth?: number; onDraw?: (points: number[]) => void;
}) {
    type CanvasPoint = { x: number; y: number };
    type CanvasGesture = {
        id: string; layer: CanvasLayer; mode: 'pending' | 'drag' | 'transform'; moved: boolean;
        x: number; y: number; scaleX: number; scaleY: number; rotation: number;
        width: number; height: number; center: CanvasPoint; pointerStart: CanvasPoint;
        rollback: { x: number; y: number; scaleX: number; scaleY: number; rotation: number };
        pair?: { cx: number; cy: number; distance: number; angle: number };
    };
    const host = useRef<HTMLDivElement>(null); const stage = useRef<Konva.Stage | null>(null); const transformer = useRef<Konva.Transformer | null>(null); const nodes = useRef<Record<string, Konva.Node | null>>({});
    const [displayWidth, setDisplayWidth] = useState(480); const [guides, setGuides] = useState({ x: false, y: false }); const [strokePoints, setStrokePoints] = useState<number[] | null>(null); const [editingTextId, setEditingTextId] = useState<string | null>(null); const [fontRevision, setFontRevision] = useState(0); const [fontLoadError, setFontLoadError] = useState<string | null>(null); const image = useStageImage(imageUrl);
    const pointerControls = typeof window !== 'undefined' && ((navigator.maxTouchPoints ?? 0) > 0 || (typeof window.matchMedia === 'function' && window.matchMedia('(pointer: coarse)').matches));
    const pointers = useRef(new Map<number, CanvasPoint>()); const gesture = useRef<CanvasGesture | null>(null);
    const lastTap = useRef<{ id: string; time: number; point: CanvasPoint } | null>(null); const textEditor = useRef<HTMLTextAreaElement | null>(null);
    const selectedKind = layout.layers.find(layer => layer.id === selectedId)?.type;
    const selectedLayer = layout.layers.find(layer => layer.id === selectedId) ?? null;
    const editingText = layout.layers.find(layer => layer.id === editingTextId && layer.type === 'text');
    const pointerRuntime = useRef({ layout, scale: 1, editable, drawing, editing: Boolean(editingTextId), onSelect, onUpdate });
    const scale = displayWidth / layout.width; const displayHeight = displayWidth * layout.height / layout.width;
    const fontSignature = layout.layers.filter(layer => layer.type === 'text').map(layer => `${layer.font ?? 'jakarta'}:${Boolean(layer.italic)}`).sort().join('|');
    pointerRuntime.current = { layout, scale, editable, drawing, editing: Boolean(editingTextId), onSelect, onUpdate };
    useEffect(() => {
        if (!host.current) return;
        const measure = () => setDisplayWidth(Math.max(220, Math.min(620, host.current?.clientWidth ?? 480)));
        measure(); const observer = new ResizeObserver(measure); observer.observe(host.current); return () => observer.disconnect();
    }, []);
    useEffect(() => {
        let active = true;
        const textLayers = layout.layers.filter(layer => layer.type === 'text');
        setFontLoadError(null);
        void loadCompositionFonts(textLayers).then(() => {
            if (active) setFontRevision(revision => revision + 1);
        }).catch(error => {
            if (active) setFontLoadError(error instanceof Error ? error.message : 'A composition font could not be loaded.');
        });
        return () => { active = false; };
    }, [fontSignature]);
    useEffect(() => {
        if (!editable || drawing || editingText || !transformer.current) return;
        const node = selectedId && selectedKind !== 'draw' ? nodes.current[selectedId] : null;
        transformer.current.nodes(node ? [node] : []); transformer.current.getLayer()?.batchDraw();
    }, [editable, drawing, editingText, selectedId, selectedKind, layout.layers, fontRevision]);
    useEffect(() => { if (!editable || drawing) setEditingTextId(null); }, [editable, drawing]);
    useEffect(() => { if (editable && editTextId) { setEditingTextId(editTextId); onEditStart?.(editTextId); } }, [editable, editTextId]);
    useEffect(() => {
        const editor = textEditor.current;
        if (!editingText || !editor) return;
        editor.focus({ preventScroll: true });
        editor.setSelectionRange(editor.value.length, editor.value.length);
    }, [editingTextId, editingText?.id]);
    useEffect(() => {
        layout.layers.filter(layer => layer.type === 'image').forEach(layer => {
            const node = nodes.current[layer.id];
            if (!node || !(node instanceof Konva.Image)) return;
            if (layer.effect && layer.effect !== 'none' && image) node.cache();
            else node.clearCache();
        });
    }, [image, layout.layers]);
    const colors = canvasBackgrounds[layout.background] ?? canvasBackgrounds.mint;
    const pointerPoint = (stage: Konva.Stage | null): number[] | null => {
        const point = stage?.getPointerPosition();
        return point ? [point.x / scale, point.y / scale] : null;
    };
    const startPointer = (event: Konva.KonvaEventObject<MouseEvent | TouchEvent>) => {
        if (!editable) return;
        if (drawing) {
            event.evt.preventDefault();
            const point = pointerPoint(event.target.getStage());
            if (point) setStrokePoints(point);
        } else if (event.target === event.target.getStage()) onSelect?.(null);
    };
    const movePointer = (event: Konva.KonvaEventObject<MouseEvent | TouchEvent>) => {
        if (!drawing || !strokePoints) return;
        event.evt.preventDefault();
        const point = pointerPoint(event.target.getStage());
        if (!point) return;
        setStrokePoints(current => {
            if (!current || current.length >= 512) return current;
            const last = current.length - 2;
            if (Math.hypot(point[0] - current[last], point[1] - current[last + 1]) < 5) return current;
            return [...current, ...point];
        });
    };
    const finishPointer = () => {
        if (drawing && strokePoints && strokePoints.length >= 4) onDraw?.(strokePoints);
        setStrokePoints(null);
    };
    const deselectAnchor = selectedLayer ? (() => {
        const radians = selectedLayer.rotation * Math.PI / 180;
        const center = layerCenter(selectedLayer);
        return {
            x: Math.max(22, Math.min(displayWidth - 22, (center.x - Math.cos(radians) * selectedLayer.width / 2 + Math.sin(radians) * selectedLayer.height / 2) * scale)),
            y: Math.max(22, Math.min(displayHeight - 22, (center.y - Math.sin(radians) * selectedLayer.width / 2 - Math.cos(radians) * selectedLayer.height / 2) * scale)),
        };
    })() : null;
    const finishTransform = (layer: CanvasLayer, node: Konva.Node) => {
        const scaleX = node.scaleX(); const scaleY = node.scaleY();
        const rotation = ((node.rotation() + 180) % 360 + 360) % 360 - 180;
        const patch: Partial<CanvasLayer> = { x: node.x(), y: node.y(), rotation };
        if (layer.type === 'image') { patch.width = Math.max(32, layer.width * scaleX); patch.height = Math.max(32, layer.height * scaleY); }
        else if (layer.type === 'text') { patch.width = Math.max(60, layer.width * scaleX); patch.height = Math.max(32, layer.height * scaleY); patch.font_size = Math.max(18, Math.min(128, Math.round((layer.font_size ?? 36) * scaleY))); }
        else if (layer.type === 'sticker') { const size = Math.max(32, Math.min(512, layer.width * Math.max(scaleX, scaleY))); patch.width = size; patch.height = size; }
        else { patch.width = Math.max(32, layer.width * scaleX); patch.height = Math.max(32, layer.height * scaleY); }
        node.scaleX(1); node.scaleY(1); onUpdate?.(layer.id, patch);
    };
    useEffect(() => {
        if (!pointerControls || !editable || !host.current) return;
        const element = host.current;
        const getPoint = (event: PointerEvent): CanvasPoint | null => {
            const currentStage = stage.current;
            if (!currentStage) return null;
            currentStage.setPointersPositions(event);
            const point = currentStage.getPointerPosition();
            return point ? { x: point.x / pointerRuntime.current.scale, y: point.y / pointerRuntime.current.scale } : null;
        };
        const getLayerAtPointer = (currentStage: Konva.Stage): CanvasLayer | null => {
            const point = currentStage.getPointerPosition();
            if (!point) return null;
            let node: Konva.Node | null = currentStage.getIntersection(point);
            while (node && node !== currentStage) {
                const layer = pointerRuntime.current.layout.layers.find(item => nodes.current[item.id] === node);
                if (layer) return layer;
                node = node.getParent();
            }
            return null;
        };
        const makeGesture = (layer: CanvasLayer, point: CanvasPoint): CanvasGesture | null => {
            const node = nodes.current[layer.id];
            if (!node) return null;
            const scaleX = node.scaleX(); const scaleY = node.scaleY(); const width = layer.width * scaleX; const height = layer.height * scaleY;
            const rotation = node.rotation() * Math.PI / 180;
            return {
                id: layer.id, layer, mode: 'pending', moved: false,
                x: node.x(), y: node.y(), scaleX, scaleY, rotation: node.rotation(), width, height,
                center: { x: node.x() + Math.cos(rotation) * width / 2 - Math.sin(rotation) * height / 2, y: node.y() + Math.sin(rotation) * width / 2 + Math.cos(rotation) * height / 2 },
                pointerStart: point,
                rollback: { x: node.x(), y: node.y(), scaleX, scaleY, rotation: node.rotation() },
            };
        };
        const placeAtCenter = (currentGesture: CanvasGesture, center: CanvasPoint, ratio: number, rotationDegrees: number) => {
            const node = nodes.current[currentGesture.id];
            if (!node) return;
            const layer = currentGesture.layer;
            const scaleX = currentGesture.scaleX * ratio; const scaleY = currentGesture.scaleY * ratio;
            const scaledWidth = layer.width * scaleX; const scaledHeight = layer.height * scaleY;
            const position = layerPositionForCenter(center.x, center.y, scaledWidth, scaledHeight, rotationDegrees);
            const bounded = keepLayerReachable(position.x, position.y, scaledWidth, scaledHeight, rotationDegrees, pointerRuntime.current.layout.width, pointerRuntime.current.layout.height);
            node.scaleX(scaleX); node.scaleY(scaleY); node.rotation(rotationDegrees);
            node.position(bounded);
            node.getLayer()?.batchDraw();
        };
        const restoreGesture = () => {
            const currentGesture = gesture.current;
            const node = currentGesture && nodes.current[currentGesture.id];
            if (currentGesture && node) {
                node.position({ x: currentGesture.rollback.x, y: currentGesture.rollback.y });
                node.scaleX(currentGesture.rollback.scaleX); node.scaleY(currentGesture.rollback.scaleY); node.rotation(currentGesture.rollback.rotation);
                node.getLayer()?.batchDraw();
            }
            pointers.current.clear(); gesture.current = null;
        };
        const handlePointerDown = (event: PointerEvent) => {
            const target = event.target;
            if (!(target instanceof Element)) return;
            if (!target.closest('.konvajs-content') || target.closest('.mc-canvas-text-editor')) { lastTap.current = null; return; }
            const runtime = pointerRuntime.current;
            if (!runtime.editable || runtime.drawing || runtime.editing) return;
            const currentStage = stage.current; const point = getPoint(event);
            if (!currentStage || !point) return;
            if (pointers.current.size === 1 && gesture.current) {
                const currentGesture = gesture.current;
                if (currentGesture.layer.type === 'draw') return;
                pointers.current.set(event.pointerId, point);
                const pair = [...pointers.current.values()].slice(0, 2);
                const [first, second] = pair;
                const dx = second.x - first.x; const dy = second.y - first.y; const distance = Math.hypot(dx, dy);
                if (distance < 2) { pointers.current.delete(event.pointerId); return; }
                const node = nodes.current[currentGesture.id];
                if (!node) { pointers.current.delete(event.pointerId); return; }
                const replacement = makeGesture(currentGesture.layer, first);
                if (!replacement) { pointers.current.delete(event.pointerId); return; }
                replacement.rollback = currentGesture.rollback;
                replacement.mode = 'transform'; replacement.moved = true;
                replacement.pair = { cx: (first.x + second.x) / 2, cy: (first.y + second.y) / 2, distance, angle: Math.atan2(dy, dx) };
                gesture.current = replacement;
            } else if (pointers.current.size === 0) {
                const layer = getLayerAtPointer(currentStage);
                if (!layer) { runtime.onSelect?.(null); setEditingTextId(null); lastTap.current = null; return; }
                const previous = lastTap.current;
                const now = Date.now();
                if (layer.type === 'text' && previous?.id === layer.id && now - previous.time <= 350 && Math.hypot(point.x - previous.point.x, point.y - previous.point.y) <= 24 / pointerRuntime.current.scale) {
                    if (event.cancelable) event.preventDefault();
                    event.stopPropagation();
                    lastTap.current = null;
                    onEditStart?.(layer.id);
                    setEditingTextId(layer.id);
                    return;
                }
                const nextGesture = makeGesture(layer, point);
                if (!nextGesture) return;
                runtime.onSelect?.(layer.id); setEditingTextId(null);
                gesture.current = nextGesture; pointers.current.set(event.pointerId, point);
            } else return;
            if (event.cancelable) event.preventDefault();
            event.stopPropagation();
            if (!element.hasPointerCapture(event.pointerId)) element.setPointerCapture(event.pointerId);
        };
        const handlePointerMove = (event: PointerEvent) => {
            if (!pointers.current.has(event.pointerId)) return;
            const point = getPoint(event); const currentGesture = gesture.current;
            if (!point || !currentGesture) return;
            pointers.current.set(event.pointerId, point);
            const node = nodes.current[currentGesture.id];
            if (!node) return;
            if (pointers.current.size >= 2 && currentGesture.pair) {
                const [first, second] = [...pointers.current.values()].slice(0, 2);
                const dx = second.x - first.x; const dy = second.y - first.y; const distance = Math.hypot(dx, dy);
                const pair = currentGesture.pair;
                const fontSize = currentGesture.layer.font_size ?? 36;
                const minRatio = Math.max(32 / currentGesture.width, 32 / currentGesture.height, currentGesture.layer.type === 'text' ? 18 / fontSize : 0.01);
                const maxRatio = Math.max(minRatio, Math.min(2160 / currentGesture.width, 2700 / currentGesture.height, currentGesture.layer.type === 'sticker' ? 512 / currentGesture.width : Infinity, currentGesture.layer.type === 'text' ? 128 / fontSize : Infinity));
                const ratio = Math.max(minRatio, Math.min(maxRatio, distance / pair.distance));
                const center = { x: currentGesture.center.x + (first.x + second.x) / 2 - pair.cx, y: currentGesture.center.y + (first.y + second.y) / 2 - pair.cy };
                const angleDelta = Math.atan2(Math.sin(Math.atan2(dy, dx) - pair.angle), Math.cos(Math.atan2(dy, dx) - pair.angle));
                const rotation = currentGesture.rotation + angleDelta * 180 / Math.PI;
                placeAtCenter(currentGesture, center, ratio, rotation);
                currentGesture.moved = true;
            } else {
                const dx = point.x - currentGesture.pointerStart.x; const dy = point.y - currentGesture.pointerStart.y;
                if (currentGesture.mode === 'pending' && Math.hypot(dx, dy) >= 4) currentGesture.mode = 'drag';
                if (currentGesture.mode === 'drag') {
                    placeAtCenter(currentGesture, { x: currentGesture.center.x + dx, y: currentGesture.center.y + dy }, 1, currentGesture.rotation);
                    currentGesture.moved = true;
                }
            }
            if (event.cancelable) event.preventDefault();
            event.stopPropagation();
        };
        const handlePointerUp = (event: PointerEvent) => {
            if (!pointers.current.has(event.pointerId)) return;
            const currentGesture = gesture.current; const pointer = pointers.current.get(event.pointerId);
            pointers.current.delete(event.pointerId);
            if (currentGesture) {
                const node = nodes.current[currentGesture.id];
                if (node && currentGesture.mode !== 'pending') finishTransform(currentGesture.layer, node);
                else if (currentGesture.mode === 'pending' && pointer && currentGesture.layer.type === 'text') {
                    const previous = lastTap.current; const now = Date.now();
                    if (previous?.id === currentGesture.id && now - previous.time <= 350 && Math.hypot(pointer.x - previous.point.x, pointer.y - previous.point.y) <= 24 / pointerRuntime.current.scale) {
                        onEditStart?.(currentGesture.id); setEditingTextId(currentGesture.id); lastTap.current = null;
                    } else lastTap.current = { id: currentGesture.id, time: now, point: pointer };
                } else lastTap.current = null;
            }
            if (element.hasPointerCapture(event.pointerId)) element.releasePointerCapture(event.pointerId);
            if (currentGesture?.mode === 'transform' && pointers.current.size > 0) {
                for (const pointerId of pointers.current.keys()) if (element.hasPointerCapture(pointerId)) element.releasePointerCapture(pointerId);
                pointers.current.clear();
            }
            if (pointers.current.size === 0) gesture.current = null;
            event.stopPropagation();
        };
        const handlePointerCancel = () => restoreGesture();
        element.addEventListener('pointerdown', handlePointerDown);
        element.addEventListener('pointermove', handlePointerMove);
        element.addEventListener('pointerup', handlePointerUp);
        element.addEventListener('pointercancel', handlePointerCancel);
        element.addEventListener('lostpointercapture', handlePointerCancel);
        return () => {
            element.removeEventListener('pointerdown', handlePointerDown);
            element.removeEventListener('pointermove', handlePointerMove);
            element.removeEventListener('pointerup', handlePointerUp);
            element.removeEventListener('pointercancel', handlePointerCancel);
            element.removeEventListener('lostpointercapture', handlePointerCancel);
            restoreGesture();
        };
    }, [editable, pointerControls]);
    const handleDragMove = (event: Konva.KonvaEventObject<DragEvent>, layer: CanvasLayer) => {
        const node = event.target; const xNear = Math.abs(node.x() + layer.width / 2 - layout.width / 2) < 16; const yNear = Math.abs(node.y() + layer.height / 2 - layout.height / 2) < 16;
        if (xNear) node.x((layout.width - layer.width) / 2); if (yNear) node.y((layout.height - layer.height) / 2);
        const bounded = keepLayerReachable(node.x(), node.y(), layer.width * node.scaleX(), layer.height * node.scaleY(), node.rotation(), layout.width, layout.height);
        node.position(bounded); setGuides({ x: xNear, y: yNear });
    };
    const selectEvents = (layer: CanvasLayer) => ({
        draggable: editable && !drawing && !pointerControls,
        onClick: (event: Konva.KonvaEventObject<MouseEvent>) => { if (pointerControls) return; event.cancelBubble = true; if (layer.type === 'text' && selectedId === layer.id) { onEditStart?.(layer.id); setEditingTextId(layer.id); } else { setEditingTextId(null); onSelect?.(layer.id); } },
        onTap: (event: Konva.KonvaEventObject<TouchEvent>) => { if (pointerControls) return; event.cancelBubble = true; if (layer.type === 'text' && selectedId === layer.id) { onEditStart?.(layer.id); setEditingTextId(layer.id); } else { setEditingTextId(null); onSelect?.(layer.id); } },
        onDblClick: (event: Konva.KonvaEventObject<MouseEvent>) => { if (pointerControls || layer.type !== 'text') return; event.cancelBubble = true; onSelect?.(layer.id); onEditStart?.(layer.id); setEditingTextId(layer.id); },
        onDblTap: (event: Konva.KonvaEventObject<TouchEvent>) => { if (pointerControls || layer.type !== 'text') return; event.cancelBubble = true; onSelect?.(layer.id); onEditStart?.(layer.id); setEditingTextId(layer.id); },
        onDragMove: (event: Konva.KonvaEventObject<DragEvent>) => handleDragMove(event, layer),
        onDragEnd: (event: Konva.KonvaEventObject<DragEvent>) => { const node = event.target; onUpdate?.(layer.id, { x: node.x(), y: node.y() }); setGuides({ x: false, y: false }); },
        onTransformEnd: (event: Konva.KonvaEventObject<Event>) => finishTransform(layer, event.target),
    });
    return <div ref={host} className={`mc-canvas-frame${editable ? ' is-editable' : ''}`} style={{ aspectRatio: '4 / 5' }}>
        <KonvaStage ref={stage} width={displayWidth} height={displayHeight} scaleX={scale} scaleY={scale} onMouseDown={event => { if (pointerControls || event.target !== event.target.getStage()) return; setEditingTextId(null); startPointer(event); }} onTouchStart={event => { if (pointerControls) { if (drawing) startPointer(event); return; } if (event.target === event.target.getStage()) setEditingTextId(null); startPointer(event); }} onMouseMove={movePointer} onTouchMove={movePointer} onMouseUp={finishPointer} onTouchEnd={finishPointer} onTouchCancel={() => setStrokePoints(null)}>
            <KonvaLayer>
                <KonvaRect x={0} y={0} width={layout.width} height={layout.height} fillLinearGradientStartPoint={{ x: 0, y: 0 }} fillLinearGradientEndPoint={{ x: layout.width, y: layout.height }} fillLinearGradientColorStops={[0, colors.first, 1, colors.second]} listening={false} />
                {layout.background === 'forest' && Array.from({ length: 36 }, (_, index) => <KonvaRect key={`dot-${index}`} x={36 + (index % 6) * 194} y={42 + Math.floor(index / 6) * 210} width={3} height={3} cornerRadius={2} fill="#e8bb45" opacity={0.42} listening={false} />)}
                {layout.layers.map(layer => {
                    const common = { key: layer.id, ref: (node: Konva.Node | null) => { nodes.current[layer.id] = node; }, x: layer.x, y: layer.y, width: layer.width, height: layer.height, rotation: layer.rotation, opacity: layer.opacity, ...selectEvents(layer) };
                    if (layer.type === 'image') {
                        const filter = layer.effect === 'mono' ? Konva.Filters.Grayscale : layer.effect === 'warm' ? Konva.Filters.Sepia : null;
                        return image ? <KonvaImage {...common} image={image} filters={filter ? [filter] : []} listening={editable} /> : <KonvaRect {...common} fill="#dce9df" stroke="#98b3a1" strokeWidth={2} dash={[9, 7]} listening={editable} />;
                    }
                    if (layer.type === 'draw') return <KonvaLine {...common} draggable={false} points={layer.points ?? []} stroke={layer.stroke ?? '#f4c84e'} strokeWidth={layer.stroke_width ?? 18} lineCap={layer.draw_style === 'pencil' ? 'square' : 'round'} lineJoin={layer.draw_style === 'pencil' ? 'miter' : 'round'} tension={layer.draw_style === 'brush' ? 0.3 : 0} listening={editable} />;
                    if (layer.type === 'sticker') return <KonvaSticker key={layer.id} layer={layer} common={common} />;
                    const font = visualFontFamily(layer.font);
                    return <KonvaGroup {...common} key={`${layer.id}:${fontRevision}`} visible={editingTextId !== layer.id}>
                        {layer.background_color && <KonvaRect x={-10} y={-8} width={layer.width + 20} height={layer.height + 16} fill={layer.background_color} cornerRadius={12} opacity={0.92} listening={false} />}
                        <KonvaText x={0} y={0} width={layer.width} height={layer.height} text={layer.text ?? ''} fontFamily={font} fontSize={layer.font_size ?? 36} fontStyle={`${layer.bold ? 'bold ' : ''}${layer.italic ? 'italic ' : ''}`.trim() || 'normal'} fill={layer.color ?? '#173e32'} align={layer.align ?? 'left'} verticalAlign="middle" wrap="word" lineHeight={1.15} listening={editable} />
                    </KonvaGroup>;
                })}
                {editable && guides.x && <KonvaLine points={[layout.width / 2, 0, layout.width / 2, layout.height]} stroke="#e8bb45" strokeWidth={2} dash={[12, 8]} listening={false} />}
                {editable && guides.y && <KonvaLine points={[0, layout.height / 2, layout.width, layout.height / 2]} stroke="#e8bb45" strokeWidth={2} dash={[12, 8]} listening={false} />}
                {drawing && strokePoints && <KonvaLine points={strokePoints} stroke={drawColor} strokeWidth={drawWidth} lineCap="round" lineJoin="round" tension={0.25} listening={false} />}
                {editable && !drawing && !editingText && <KonvaTransformer ref={transformer} enabledAnchors={pointerControls ? [] : undefined} rotateEnabled={!pointerControls} rotateAnchorOffset={24} anchorCornerRadius={7} keepRatio={selectedKind === 'image' || selectedKind === 'sticker'} flipEnabled={false} anchorSize={12} anchorStroke="#174936" anchorFill="#e8f4eb" borderStroke="#438566" borderStrokeWidth={2} boundBoxFunc={(oldBox, nextBox) => nextBox.width < 32 || nextBox.height < 32 ? oldBox : nextBox} />}
            </KonvaLayer>
        </KonvaStage>
        {editingText && <textarea ref={textEditor} className="mc-canvas-text-editor" aria-label="Edit text on canvas. Press Escape to cancel text editing." value={editingText.text ?? ''} maxLength={250} style={{ left: editingText.x * scale, top: editingText.y * scale, width: editingText.width * scale, height: editingText.height * scale, transform: `rotate(${editingText.rotation}deg)`, fontFamily: `"${visualFontFamily(editingText.font)}", sans-serif`, fontSize: Math.max(16, (editingText.font_size ?? 36) * scale), color: editingText.color ?? '#173e32', fontWeight: editingText.bold ? 700 : 400, fontStyle: editingText.italic ? 'italic' : 'normal', textAlign: editingText.align ?? 'left', background: editingText.background_color ?? 'rgba(255,255,255,.92)' }} onChange={event => onTextChange?.(editingText.id, event.target.value)} onBlur={() => { setEditingTextId(null); onEditEnd?.(); }} onPointerDown={event => event.stopPropagation()} onKeyDown={event => { if (event.key === 'Escape') { event.preventDefault(); event.stopPropagation(); setEditingTextId(null); onEditCancel?.(editingText.id); event.currentTarget.blur(); } else if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) { event.preventDefault(); event.currentTarget.blur(); } }} />}
        {editable && selectedLayer && deselectAnchor && <button type="button" className="mc-canvas-deselect" aria-label="Deselect selected object" title="Deselect object" style={{ left: deselectAnchor.x, top: deselectAnchor.y }} onPointerDown={event => event.stopPropagation()} onClick={event => { event.stopPropagation(); lastTap.current = null; setEditingTextId(null); onSelect?.(null); }}><X size={15} /></button>}
        {fontLoadError && <div className="mc-canvas-font-error" role="alert">{fontLoadError}</div>}
    </div>;
}
function PostMedia({ post }: { post: Post }) { const hasLayeredArt = post.post_format === 'visual' && post.visual_layout?.version === 2; return <>{post.image_url && !hasLayeredArt && <div className="mc-post-media"><img src={post.image_url} alt={post.post_format === 'visual' ? 'Community visual post' : 'Shared community photo'} loading="lazy" /></div>}{post.resource && <a className="mc-resource" href={post.resource.url}><strong>{post.resource.title} <ArrowUpRight size={13} /></strong><span>{post.resource.description || 'Open this approved wellness resource.'}</span></a>}</>; }
function VisualFontPicker({ value, recent, onSelect }: {
    value: CommunityVisualFontId; recent: CommunityVisualFontId[]; onSelect: (id: CommunityVisualFontId) => void;
}) {
    const [query, setQuery] = useState('');
    const [category, setCategory] = useState<'All' | 'Recent' | string>('All');
    const [loaded, setLoaded] = useState<Set<CommunityVisualFontId>>(() => new Set());
    const [loadError, setLoadError] = useState<string | null>(null);
    const list = useRef<HTMLDivElement>(null);
    const includeLegacy = value === 'fraunces' || recent.includes('fraunces');
    const categories = [...new Set(communityVisualFonts.filter(font => !font.legacy || includeLegacy).map(font => font.category))];
    const visibleFonts = useMemo(() => {
        const normalized = query.trim().toLocaleLowerCase();
        return communityVisualFonts.filter(font => {
            if (font.legacy && !includeLegacy) return false;
            const matchesCategory = category === 'All' || (category === 'Recent' ? recent.includes(font.id) : font.category === category);
            return matchesCategory && (!normalized || `${font.name} ${font.category}`.toLocaleLowerCase().includes(normalized));
        });
    }, [category, includeLegacy, query, recent]);
    useEffect(() => {
        const container = list.current;
        if (!container) return;
        const options = Array.from(container.querySelectorAll<HTMLButtonElement>('[data-community-font-id]'));
        const loadOption = (element: HTMLButtonElement) => {
            const font = visibleFonts.find(item => item.id === element.dataset.communityFontId);
            if (!font || loaded.has(font.id)) return;
            void loadCommunityVisualFont(font.id).then(() => {
                setLoaded(current => new Set(current).add(font.id));
                setLoadError(null);
            }).catch(error => setLoadError(error instanceof Error ? error.message : `Unable to load ${font.name}.`));
        };
        if (!('IntersectionObserver' in window)) {
            options.slice(0, 8).forEach(loadOption);
            return;
        }
        const observer = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting && entry.target instanceof HTMLButtonElement) {
                    loadOption(entry.target);
                    observer.unobserve(entry.target);
                }
            });
        }, { root: container, rootMargin: '64px 0px' });
        options.forEach(option => observer.observe(option));
        return () => observer.disconnect();
    }, [loaded, visibleFonts]);
    return <div className="mc-font-picker">
        <div className="mc-font-picker-filters">
            <label className="sr-only" htmlFor="community-font-search">Search fonts</label>
            <input id="community-font-search" type="search" value={query} onChange={event => setQuery(event.target.value)} placeholder="Search fonts" autoComplete="off" />
            <label className="sr-only" htmlFor="community-font-category">Filter fonts by category</label>
            <select id="community-font-category" value={category} onChange={event => setCategory(event.target.value)}>
                <option value="All">All categories</option>
                <option value="Recent">Recently used</option>
                {categories.map(item => <option value={item} key={item}>{item}</option>)}
            </select>
        </div>
        {loadError && <p className="mc-font-picker-error" role="alert">{loadError}</p>}
        <div className="mc-font-picker-list" ref={list} role="group" aria-label="Available fonts">
            {visibleFonts.length ? visibleFonts.map(font => <button
                type="button"
                aria-pressed={value === font.id}
                aria-label={`${font.name}, ${font.category}${font.id === value ? ', selected' : ''}`}
                title={`${font.license} · ${font.variable ? 'Variable' : `Weights ${font.weights.join(', ')}`} · ${font.subsets.join(', ')}`}
                data-community-font-id={font.id}
                data-font-loaded={loaded.has(font.id)}
                data-selected={value === font.id}
                key={font.id}
                onClick={() => onSelect(font.id)}
            >
                <span className="mc-font-picker-name" style={{ fontFamily: `"${font.family}", sans-serif` }}>{font.name}</span>
                <span className="mc-font-picker-sample" style={{ fontFamily: `"${font.family}", sans-serif` }}>Aa Bb 123</span>
            </button>) : <p className="mc-font-picker-empty">No fonts match this search.</p>}
        </div>
    </div>;
}
function ReportMenu({ type, targetId, feed, onDone }: { type: 'post' | 'comment'; targetId: number; feed: Feed; onDone: (message: string) => void }) {
    const [open, setOpen] = useState(false); const [busy, setBusy] = useState(false);
    const submit = async (reason: string) => { setBusy(true); try { await requestJson(feed.urls.report, { method: 'POST', body: JSON.stringify({ type, target_id: targetId, reason }), headers: { 'Content-Type': 'application/json' } }); setOpen(false); onDone('Your report was sent to authorized moderators.'); } catch (error) { onDone(error instanceof Error ? error.message : 'Unable to send the report.'); } finally { setBusy(false); } };
    return <Popover.Root open={open} onOpenChange={setOpen}><Popover.Trigger asChild><button type="button" className="mc-icon-button mc-report-trigger" aria-label={`Report ${type}`} title={`Report ${type}`}><Flag size={16} /></button></Popover.Trigger><Popover.Portal><Popover.Content className="mc-menu" sideOffset={6}>{reportReasons.map(reason => <button key={reason} disabled={busy} onClick={() => submit(reason)}>{reason[0].toUpperCase() + reason.slice(1)}</button>)}</Popover.Content></Popover.Portal></Popover.Root>;
}
function PostPublishAction({ busy, editing, isStudent, onPublish }: { busy: boolean; editing: boolean; isStudent: boolean; onPublish: (anonymous: boolean) => void }) {
    const [open, setOpen] = useState(false);
    if (!isStudent || editing) return <button type="button" className="mc-button mc-publish-tool" aria-label={editing ? 'Save post changes' : 'Post publicly'} disabled={busy} onClick={() => onPublish(false)}>{busy ? <LoaderCircle className="spin" size={16} /> : <Send size={16} />}<span>{editing ? 'Save' : 'Post'}</span></button>;
    return <div className="mc-post-publish"><button type="button" className="mc-button mc-publish-tool" aria-label="Post publicly" title="Post publicly" disabled={busy} onClick={() => onPublish(false)}>{busy ? <LoaderCircle className="spin" size={16} /> : <Send size={16} />}<span>Post</span></button><Popover.Root open={open} onOpenChange={setOpen}><Popover.Trigger asChild><button type="button" className="mc-publish-options" aria-label="More post options" aria-expanded={open} title="More post options" disabled={busy}><ChevronDown size={15} /></button></Popover.Trigger><Popover.Portal><Popover.Content className="mc-menu mc-publish-menu" align="end" sideOffset={6}><button type="button" disabled={busy} onClick={() => { setOpen(false); onPublish(true); }}><ShieldCheck size={14} />Post anonymously</button></Popover.Content></Popover.Portal></Popover.Root></div>;
}
function PostReactions({ post, feed, onReload, onToast }: { post: Post; feed: Feed; onReload: () => void; onToast: (message: string) => void }) {
    const [busy, setBusy] = useState(false);
    const react = async (reaction: Reaction) => { if (!feed.viewer.can_interact || busy) return; setBusy(true); try { const base = `${feed.urls.reaction_base}/${post.id}/reaction`; if (post.viewer_reaction === reaction) await requestJson(base, { method: 'DELETE' }); else await requestJson(base, { method: 'POST', body: JSON.stringify({ reaction }), headers: { 'Content-Type': 'application/json' } }); onReload(); } catch (error) { onToast(error instanceof Error ? error.message : 'Unable to save your reaction.'); } finally { setBusy(false); } };
    return <div className="mc-actions" role="group" aria-label="Post reactions">{reactionMeta.map(item => { const count = post.reaction_counts[item.key] ?? 0; return <button key={item.key} type="button" disabled={!feed.viewer.can_interact || busy} className="mc-reaction" aria-label={`${item.label}${count ? `, ${count}` : ''}`} title={item.label} data-selected={post.viewer_reaction === item.key} onClick={() => react(item.key)}>{item.icon}{count > 0 && <span>{count}</span>}</button>; })}<span className="mc-actions-spacer" />{feed.viewer.can_interact && <ReportMenu type="post" targetId={post.id} feed={feed} onDone={onToast} />}</div>;
}
function CommentThread({ comment, postId, feed, onReload, onToast, depth = 0 }: { comment: Comment; postId: number; feed: Feed; onReload: () => void; onToast: (message: string) => void; depth?: number }) {
    const [reply, setReply] = useState(false); const [edit, setEdit] = useState(false); const [text, setText] = useState(comment.content); const [busy, setBusy] = useState(false);
    const submit = async (event: FormEvent, mode: 'reply' | 'edit') => { event.preventDefault(); if (!text.trim()) return; setBusy(true); try { if (mode === 'reply') { const body = new FormData(); body.set('content', text.trim()); body.set('parent_id', String(comment.id)); await requestJson(`${feed.urls.comments_base}/${postId}/comment`, { method: 'POST', body }); } else { const body = new FormData(); body.set('content', text.trim()); body.set('_method', 'PUT'); await requestJson(`${feed.urls.comment_base}/${comment.id}`, { method: 'POST', body }); } setReply(false); setEdit(false); setText(mode === 'reply' ? '' : text); onReload(); } catch (error) { onToast(error instanceof Error ? error.message : 'Unable to save comment.'); } finally { setBusy(false); } };
    const remove = async () => { if (!confirm('Remove this comment?')) return; setBusy(true); try { const body = new FormData(); body.set('_method', 'DELETE'); await requestJson(`${feed.urls.comment_base}/${comment.id}`, { method: 'POST', body }); onReload(); } catch (error) { onToast(error instanceof Error ? error.message : 'Unable to remove comment.'); } finally { setBusy(false); } };
    return <div className="mc-comment" style={{ marginLeft: depth ? 16 : 0 }}><strong>{comment.author.name}{comment.author.role_label ? ` · ${comment.author.role_label}` : ''}</strong><p>{comment.content}</p><div className="mc-comment-actions">{depth === 0 && feed.viewer.can_interact && <button className="mc-text-button" onClick={() => { setText(''); setReply(!reply); }}>Reply</button>}{comment.can_edit && <button className="mc-text-button" onClick={() => { setText(comment.content); setEdit(!edit); }}>Edit</button>}{comment.can_delete && <button className="mc-text-button" disabled={busy} onClick={remove}>Remove</button>}{feed.viewer.can_interact && <ReportMenu type="comment" targetId={comment.id} feed={feed} onDone={onToast} />}</div>{(reply || edit) && <form className="mc-comments-form" onSubmit={e => submit(e, reply ? 'reply' : 'edit')}><input autoFocus value={text} maxLength={1000} onChange={e => setText(e.target.value)} placeholder={reply ? 'Write a respectful reply' : 'Edit comment'} /><button className="mc-button" disabled={busy}>{busy ? <LoaderCircle className="spin" size={14} /> : <Send size={14} />}{reply ? 'Reply' : 'Save'}</button></form>}{comment.replies?.map(child => <CommentThread key={child.id} comment={child} postId={postId} feed={feed} onReload={onReload} onToast={onToast} depth={1} />)}</div>;
}
function CommentsSection({ post, feed, onReload, onToast }: { post: Post; feed: Feed; onReload: () => void; onToast: (message: string) => void }) {
    const [open, setOpen] = useState(false); const [comments, setComments] = useState<Comment[]>([]); const [text, setText] = useState(''); const [busy, setBusy] = useState(false);
    const load = async () => { try { const data = await requestJson<{ comments: { data?: Comment[] } | Comment[] }>(`${feed.urls.comments_base}/${post.id}/comments`); setComments(Array.isArray(data.comments) ? data.comments : (data.comments.data ?? [])); } catch (error) { onToast(error instanceof Error ? error.message : 'Unable to load comments.'); } };
    const toggle = () => { const next = !open; setOpen(next); if (next) void load(); };
    const submit = async (event: FormEvent) => { event.preventDefault(); if (!text.trim() || busy) return; setBusy(true); try { const body = new FormData(); body.set('content', text.trim()); await requestJson(`${feed.urls.comments_base}/${post.id}/comment`, { method: 'POST', body }); setText(''); await load(); onReload(); } catch (error) { onToast(error instanceof Error ? error.message : 'Unable to add comment.'); } finally { setBusy(false); } };
    return <><button type="button" className="mc-reaction mc-comment-toggle" aria-label={`${open ? 'Hide' : 'Show'} comments${post.replies_count ? `, ${post.replies_count}` : ''}`} title={open ? 'Hide comments' : 'Comments'} aria-expanded={open} onClick={toggle}><MessageCircle size={16} />{post.replies_count > 0 && <span>{post.replies_count}</span>}</button>{open && <section className="mc-comments" aria-label="Post comments">{comments.map(comment => <CommentThread key={comment.id} comment={comment} postId={post.id} feed={feed} onReload={() => { void load(); onReload(); }} onToast={onToast} />)}{comments.length === 0 && <p className="mc-muted">No comments yet. Keep replies respectful and privacy-aware.</p>}{feed.viewer.can_interact && <form className="mc-comments-form" onSubmit={submit}><input value={text} maxLength={1000} onChange={e => setText(e.target.value)} placeholder="Add a supportive comment" /><button className="mc-button" disabled={busy}><Send size={14} />Comment</button></form>}</section>}</>;
}
function RichPostBody({ document, background = 'canvas' }: { document: RichNode; background?: PostStyle['background'] }) {
    const render = (node: RichNode, key: string): React.ReactNode => {
        const children = node.content?.map((child, index) => render(child, `${key}-${index}`));
        if (node.type === 'text') {
            let content: React.ReactNode = node.text ?? '';
            for (const mark of node.marks ?? []) {
                if (mark.type === 'bold') content = <strong key={`${key}-bold`}>{content}</strong>;
                if (mark.type === 'italic') content = <em key={`${key}-italic`}>{content}</em>;
                if (mark.type === 'strike') content = <s key={`${key}-strike`}>{content}</s>;
                if (mark.type === 'code') content = <code key={`${key}-code`}>{content}</code>;
                if (mark.type === 'textStyle') {
                    const attrs = mark.attrs ?? {};
                    const family = attrs.fontFamily && fontFamilyIds[attrs.fontFamily] ? attrs.fontFamily : undefined;
                    const size = fontSizes.includes(attrs.fontSize as typeof fontSizes[number]) ? attrs.fontSize : undefined;
                    const requestedColor = (attrs.color ?? '').toLowerCase();
                    const color = textColors.includes(requestedColor as typeof textColors[number]) ? (requestedColor === '#ffffff' && background !== 'forest-dots' ? '#173e32' : requestedColor) : undefined;
                    content = <span key={`${key}-style`} style={{ ...(family ? { fontFamily: `"${family}", sans-serif` } : {}), ...(size ? { fontSize: size } : {}), ...(color ? { color } : {}) }}>{content}</span>;
                }
            }
            return <React.Fragment key={key}>{content}</React.Fragment>;
        }
        const align = ['left', 'center', 'right'].includes(node.attrs?.textAlign ?? '') ? node.attrs?.textAlign : undefined;
        if (node.type === 'paragraph') return <p key={key} style={align ? { textAlign: align } : undefined}>{children}</p>;
        if (node.type === 'heading') return node.attrs?.level === 3
            ? <h3 key={key} style={align ? { textAlign: align } : undefined}>{children}</h3>
            : <h2 key={key} style={align ? { textAlign: align } : undefined}>{children}</h2>;
        if (node.type === 'bulletList') return <ul key={key}>{children}</ul>;
        if (node.type === 'orderedList') {
            const start = Number.isInteger(node.attrs?.start) && (node.attrs?.start ?? 1) >= 1 && (node.attrs?.start ?? 1) <= 1000 ? node.attrs?.start : undefined;
            const listType = ['1', 'a', 'A', 'i', 'I'].includes(node.attrs?.type ?? '') ? node.attrs?.type as '1' | 'a' | 'A' | 'i' | 'I' : undefined;
            return <ol key={key} start={start} type={listType}>{children}</ol>;
        }
        if (node.type === 'listItem') return <li key={key}>{children}</li>;
        if (node.type === 'hardBreak') return <br key={key} />;
        return <React.Fragment key={key}>{children}</React.Fragment>;
    };
    return <>{render(document, 'doc')}</>;
}
function RichPostView({ document, style }: { document: RichNode; style: PostStyle }) {
    return <div className="mc-post-rich" data-background={style.background} data-font={style.font} data-size={style.size}><RichPostBody document={document} background={style.background} /></div>;
}

function CommunityPostCard({ post, feed, onReload, onEdit, onToast, showModerationActions }: { post: Post; feed: Feed; onReload: () => void; onEdit: (post: Post) => void; onToast: (message: string) => void; showModerationActions: boolean }) {
    const reduced = useReducedMotion(); const [busy, setBusy] = useState(false);
    const [removeOpen, setRemoveOpen] = useState(false); const [removeError, setRemoveError] = useState<string | null>(null);
    const remove = async () => { if (!post.is_owner || busy) return; setBusy(true); setRemoveError(null); try { await requestJson(`${feed.urls.delete_base}/${post.id}`, { method: 'DELETE' }); setRemoveOpen(false); onReload(); onToast('Your post was removed.'); } catch (error) { setRemoveError(error instanceof Error ? error.message : 'Unable to remove post. Please try again.'); } finally { setBusy(false); } };
    const moderate = async (action: 'pin' | 'hide' | 'restore') => {
        const base = feed.urls[`moderation_${action}` as keyof Feed['urls']];
        if (!base) return onToast('Administrator feed controls are unavailable. Refresh and try again.');
        let reason: string | undefined;
        if (action === 'hide') {
            reason = window.prompt('Why are you removing this post from Community Circle?')?.trim();
            if (!reason) return;
        }
        if (action === 'hide' && !window.confirm('Remove this post from the student feed? Its moderation record is retained and an admin can restore it if needed.')) return;
        setBusy(true);
        try {
            const url = base.replace('{postId}', String(post.id));
            const payload: Record<string, unknown> = {};
            if (reason) payload.reason = reason;
            if (action === 'pin') payload.pinned = !post.is_pinned;
            const response = await requestJson<{ message?: string }>(url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
            onToast(response.message ?? 'Feed updated.');
            onReload();
        } catch (error) { onToast(error instanceof Error ? error.message : 'The moderation action could not be saved.'); }
        finally { setBusy(false); }
    };
    const style = post.post_style ?? { background: 'canvas', font: 'jakarta', size: 'standard' };
    const postContent = post.post_format === 'visual' && post.visual_layout?.version === 2
        ? <>
            <div className="mc-post-artwork"><CompositionCanvas layout={post.visual_layout as VisualComposition} imageUrl={post.composition_image_url ?? null} /><span className="sr-only">Visual community composition</span></div>
            {post.rich_content?.type === 'doc' && <div className="mc-art-caption"><RichPostView document={post.rich_content} style={defaultRichStyle} /></div>}
        </>
        : post.post_format === 'rich' && post.rich_content
            ? <RichPostView document={post.rich_content} style={style} />
            : <p>{post.message}</p>;
    return <motion.article layout={!reduced} initial={reduced ? false : { opacity: 0, y: 8 }} animate={{ opacity: 1, y: 0 }} className="mc-card mc-post" id={`community-post-${post.id}`}>
        <div className="mc-post-top"><PostAuthor post={post} /><div className="mc-post-owner-actions">{post.is_owner && <><button type="button" className="mc-icon-button mc-post-delete" aria-label="Delete your post" title="Delete your post" disabled={busy} onClick={() => { setRemoveError(null); setRemoveOpen(true); }}><Trash2 size={15} /></button><Popover.Root><Popover.Trigger asChild><button type="button" className="mc-icon-button mc-post-menu-trigger" aria-label="Post options" title="Post options"><MoreHorizontal size={18} /></button></Popover.Trigger><Popover.Portal><Popover.Content className="mc-menu" sideOffset={6}><button type="button" onClick={() => onEdit(post)}><Pencil size={13} /> Edit post</button><button type="button" onClick={() => onToast('Use the report button below to notify authorized moderators.')}><CircleHelp size={13} /> Safety help</button></Popover.Content></Popover.Portal></Popover.Root></>}{!post.is_owner && <Popover.Root><Popover.Trigger asChild><button type="button" className="mc-icon-button mc-post-menu-trigger" aria-label="Post options" title="Post options"><MoreHorizontal size={18} /></button></Popover.Trigger><Popover.Portal><Popover.Content className="mc-menu" sideOffset={6}><button type="button" onClick={() => onToast('Use the report button below to notify authorized moderators.')}><CircleHelp size={13} /> Safety help</button></Popover.Content></Popover.Portal></Popover.Root>}</div></div>
        {showModerationActions && feed.viewer.can_moderate && (post.moderation_status === 'pending' || post.moderation_status === 'flagged') && <div className="mc-moderation-notice"><ShieldCheck size={15} /><span><strong>{post.moderation_status === 'flagged' ? 'Private safety check' : 'Legacy post'}</strong> · Routine posts publish immediately; no approval is needed to share.</span></div>}
        <div className="mc-post-body">{post.title && <h2>{post.title}</h2>}{postContent}<div className="mc-post-tags"><span className="mc-tag"><CommunityCategoryIcon categoryKey={post.category} size={13} />{post.category_label}</span>{post.support_label && <span className="mc-tag">{post.support_label}</span>}{post.post_format === 'visual' && <span className="mc-tag"><ImagePlus size={11} /> Visual post</span>}</div></div>
        {showModerationActions && feed.viewer.can_moderate && <div className="mc-moderation-actions" aria-label={`Admin controls for post ${post.id}`}>
            {(post.is_approved || post.moderation_status === 'pending' || post.moderation_status === 'flagged') && <button type="button" disabled={busy} className="mc-text-button mc-moderation-hide" onClick={() => void moderate('hide')}><Trash2 size={13} />Remove post</button>}
            {post.is_approved && <button type="button" disabled={busy} className="mc-button-secondary" onClick={() => void moderate('pin')}><Pin size={13} />{post.is_pinned ? 'Unpin post' : 'Pin post'}</button>}
            {post.can_restore && <button type="button" disabled={busy} className="mc-button-secondary" onClick={() => void moderate('restore')}><RotateCcw size={14} />Restore to feed</button>}
        </div>}
        <PostMedia post={post} />{post.is_approved !== false && <div className="mc-post-social"><PostReactions post={post} feed={feed} onReload={onReload} onToast={onToast} /><CommentsSection post={post} feed={feed} onReload={onReload} onToast={onToast} /></div>}
        <RemovePostDialog open={removeOpen} busy={busy} error={removeError} onOpenChange={open => { setRemoveError(null); setRemoveOpen(open); }} onConfirm={() => void remove()} />
    </motion.article>;
}
function CommunityEmptyState({ canInteract, onCompose, tab, filtered }: { canInteract: boolean; onCompose: () => void; tab: CommunityTab; filtered: boolean }) {
    const copy = tab === 'mine'
        ? ['Your posts will appear here.', 'When you share in Community Circle, you can return here to review your posts and their status.']
        : tab === 'moderation'
            ? ['No posts in this moderation view.', 'Try another moderation filter to review a different set of posts.']
            : filtered
                ? ['No discussions match these filters.', 'Try another topic, campus, or search phrase.']
                : ['A conversation can start gently.', 'There are no published posts in this view yet. You can ask a question, share a small win, or offer encouragement.'];
    return <section className="mc-empty"><Sparkles aria-hidden="true" /><h2>{copy[0]}</h2><p>{copy[1]}</p>{canInteract && tab === 'feed' && <button className="mc-button" onClick={onCompose}><Plus size={15} aria-hidden="true" />Start a conversation</button>}</section>;
}
function CommunityFeed({ feed, tab, onReload, onEdit, onCompose, onToast }: { feed: Feed; tab: CommunityTab; onReload: () => void; onEdit: (post: Post) => void; onCompose: () => void; onToast: (message: string) => void }) {
    const posts = tab === 'mine' ? feed.my_posts : feed.posts;
    const filtered = Boolean(feed.filters.q || feed.filters.campus || feed.filters.category !== 'all');
    return <section className="mc-feed" aria-label={tab === 'moderation' ? 'Posts for moderation' : tab === 'mine' ? 'Your community posts' : 'Community discussions'} aria-live="polite">{posts.length ? posts.map(post => <CommunityPostCard key={post.id} post={post} feed={feed} onReload={onReload} onEdit={onEdit} onToast={onToast} showModerationActions={tab === 'moderation'} />) : <CommunityEmptyState canInteract={feed.viewer.can_interact} onCompose={onCompose} tab={tab} filtered={filtered} />}</section>;
}
function MyPostFilters({ status, onChange }: { status: string; onChange: (status: string) => void }) {
    return <div className="mc-my-filters"><label htmlFor="community-my-status">Show my posts</label><select id="community-my-status" className="mc-select" value={status} onChange={event => onChange(event.target.value)}><option value="all">All statuses</option><option value="published">Published</option><option value="pending">Pending</option><option value="flagged">Flagged or removed</option></select></div>;
}
function CommunityPagination({ currentPage, lastPage, total, perPage, onPage }: { currentPage: number; lastPage: number; total: number; perPage: number; onPage: (page: number) => void }) {
    if (lastPage <= 1) return null;
    const first = (currentPage - 1) * perPage + 1;
    const last = Math.min(currentPage * perPage, total);
    return <nav className="mc-pagination" aria-label="Community post pages"><span>Showing {first}–{last} of {total}</span><div><button type="button" className="mc-button-secondary" disabled={currentPage <= 1} onClick={() => onPage(currentPage - 1)}>Previous</button><span aria-current="page">Page {currentPage} of {lastPage}</span><button type="button" className="mc-button-secondary" disabled={currentPage >= lastPage} onClick={() => onPage(currentPage + 1)}>Next</button></div></nav>;
}
function CommunityGuidance({ feed }: { feed: Feed }) {
    return <footer className="mc-guidance"><p><strong>Keep this a respectful shared space.</strong> Share experiences, protect privacy, and report harmful content. Community Circle is not an emergency service.</p><a href="/student/resources">Explore wellness resources <ChevronRight size={14} aria-hidden="true" /></a>{feed.announcements.length > 0 && <details><summary>Guidance announcements <span>{feed.announcements.length}</span></summary><ul>{feed.announcements.map(item => <li key={item.id}><a href={`#community-post-${item.id}`}>{item.author.role_label ?? 'Guidance'}: {item.title || item.message.slice(0, 90)}</a></li>)}</ul></details>}</footer>;
}

function FormattingToolbar({ editor }: { editor: ReturnType<typeof useEditor> }) {
    if (!editor) return null;
    const button = (label: string, active: boolean, action: () => void, icon: React.ReactNode, disabled = false) => <button type="button" data-active={active} aria-label={label} aria-pressed={active} title={label} disabled={disabled} onMouseDown={event => event.preventDefault()} onClick={action}>{icon}</button>;
    return <div className="mc-editor-toolbar" aria-label="Text formatting">
        {button('Bold', editor.isActive('bold'), () => editor.chain().focus().toggleBold().run(), <Bold size={15} />)}
        {button('Italic', editor.isActive('italic'), () => editor.chain().focus().toggleItalic().run(), <Italic size={15} />)}
        {button('Strikethrough', editor.isActive('strike'), () => editor.chain().focus().toggleStrike().run(), <Strikethrough size={15} />)}
        {button('Heading', editor.isActive('heading'), () => editor.chain().focus().toggleHeading({ level: 2 }).run(), <Heading2 size={15} />)}
        {button('Bulleted list', editor.isActive('bulletList'), () => editor.chain().focus().toggleBulletList().run(), <List size={15} />)}
        {button('Numbered list', editor.isActive('orderedList'), () => editor.chain().focus().toggleOrderedList().run(), <ListOrdered size={15} />)}
        <span className="mc-toolbar-spacer" />
        {button('Undo', false, () => editor.chain().focus().undo().run(), <Undo2 size={15} />, !editor.can().undo())}
        {button('Redo', false, () => editor.chain().focus().redo().run(), <Redo2 size={15} />, !editor.can().redo())}
        {button('Clear formatting', false, () => editor.chain().focus().unsetAllMarks().clearNodes().unsetTextAlign().run(), <span className="mc-clear-format">T×</span>)}
    </div>;
}
function RichTextEditor({ editor, showFormatting = true }: { editor: ReturnType<typeof useEditor>; showFormatting?: boolean }) { return <div className="mc-editor-shell">{showFormatting && <FormattingToolbar editor={editor} />}<EditorContent editor={editor} /></div>; }
function EmojiPicker({ onPick }: { onPick: (emoji: string) => void }) { const [open, setOpen] = useState(false); const emojis = ['🌱', '💛', '✨', '💬', '📚', '🫶', '☀️', '🌿']; return <Popover.Root open={open} onOpenChange={setOpen}><Popover.Trigger asChild><button type="button" className="mc-icon-button" aria-label="Insert emoji"><Smile size={16} /></button></Popover.Trigger><Popover.Portal><Popover.Content className="mc-menu" sideOffset={6}>{emojis.map(emoji => <button key={emoji} onClick={() => { onPick(emoji); setOpen(false); }}>{emoji}</button>)}</Popover.Content></Popover.Portal></Popover.Root>; }
function FontPicker({ font, onChange }: { font: string; onChange: (font: string) => void }) { const fonts = [{ key: 'Georgia, serif', label: 'Serif' }, { key: 'Inter, sans-serif', label: 'Modern' }, { key: 'cursive', label: 'Soft' }]; return <div className="mc-font-picker" aria-label="Preview typeface">{fonts.map(item => <button key={item.label} type="button" data-selected={font === item.key} style={{ fontFamily: item.key }} onClick={() => onChange(item.key)}>{item.label}</button>)}</div>; }
function BackgroundStudio({ theme, onTheme, text, font }: { theme: string; onTheme: (theme: string) => void; text: string; font: string }) { const selected = backgroundThemes.find(item => item.key === theme) ?? backgroundThemes[0]; return <div><div className="mc-preview" style={selected.style}><p style={{ fontFamily: font }}>{text || 'Your message preview'}</p></div><div className="mc-backgrounds" style={{ marginTop: 10 }}>{backgroundThemes.map(item => <button key={item.key} type="button" title={item.label} className="mc-background" data-selected={item.key === theme} style={item.style} onClick={() => onTheme(item.key)} />)}</div></div>; }
function plainText(node: RichNode): string {
    if (node.type === 'text') return node.text ?? '';
    if (node.type === 'hardBreak') return '\n';
    const content = (node.content ?? []).map(plainText).join('');
    return ['paragraph', 'heading', 'listItem'].includes(node.type) ? `${content}\n` : content;
}
function EmojiMartPicker({ onPick }: { onPick: (emoji: string) => void }) {
    const host = useRef<HTMLDivElement>(null);
    useEffect(() => {
        let active = true;
        void Promise.all([import('emoji-mart'), import('@emoji-mart/data')]).then(([{ Picker }, { default: data }]) => {
            if (!active || !host.current) return;
            const picker = new Picker({ data, set: 'native', theme: 'light', perLine: 8, searchPosition: 'sticky', previewPosition: 'none', navPosition: 'bottom', onEmojiSelect: (emoji: { native?: string }) => emoji.native && onPick(emoji.native) });
            host.current.replaceChildren(picker as unknown as Node);
        });
        return () => { active = false; host.current?.replaceChildren(); };
    }, [onPick]);
    return <div className="mc-emoji-mart" ref={host} aria-label="Search and insert an emoji" />;
}
function FontStudio({ style, onChange, editor }: { style: PostStyle; onChange: (next: PostStyle) => void; editor: ReturnType<typeof useEditor> }) {
    if (!editor) return null;
    const selectedFamily = fontFamilyIds[editor.getAttributes('textStyle').fontFamily] ?? style.font;
    const selectedSize = fontSizes.includes(editor.getAttributes('textStyle').fontSize as typeof fontSizes[number]) ? editor.getAttributes('textStyle').fontSize : '16px';
    const selectedColor = String(editor.getAttributes('textStyle').color ?? '').toLowerCase();
    const alignment = editor.getAttributes('paragraph').textAlign ?? editor.getAttributes('heading').textAlign ?? 'left';
    const alignButton = (value: 'left' | 'center' | 'right', icon: React.ReactNode, label: string) => <button type="button" className="mc-studio-icon" data-selected={alignment === value} aria-label={`Align ${label.toLowerCase()}`} aria-pressed={alignment === value} title={`Align ${label.toLowerCase()}`} onMouseDown={event => event.preventDefault()} onClick={() => editor.chain().focus().setTextAlign(value).run()}>{icon}</button>;
    return <section className="mc-font-studio" aria-label="Font and text styling">
        <div className="mc-studio-selects">
            <label className="mc-studio-control"><span>Font</span><select aria-label="Font family" value={selectedFamily} onChange={event => { const font = event.target.value as PostStyle['font']; editor.chain().focus().setFontFamily(fontFamilies[font]).run(); onChange({ ...style, font }); }} style={{ fontFamily: `"${fontFamilies[selectedFamily]}", sans-serif` }}>{Object.entries(fontFamilies).map(([key, family]) => <option key={key} value={key} style={{ fontFamily: `"${family}", sans-serif` }}>{family.replace(' Variable', '')}</option>)}</select></label>
            <label className="mc-studio-control mc-size-control"><span>Size</span><select aria-label="Font size" value={selectedSize} onChange={event => editor.chain().focus().setFontSize(event.target.value).run()}>{fontSizes.map(size => <option key={size} value={size}>{size.replace('px', '')} px</option>)}</select></label>
            <div className="mc-alignment-control" role="group" aria-label="Text alignment">{alignButton('left', <AlignLeft size={15} />, 'Left')}{alignButton('center', <AlignCenter size={15} />, 'Center')}{alignButton('right', <AlignRight size={15} />, 'Right')}</div>
        </div>
        <div className="mc-color-row"><span>Text color</span><div role="group" aria-label="Text color palette" className="mc-color-palette">{textColors.filter(color => color !== '#ffffff' || style.background === 'forest-dots').map(color => <button key={color} type="button" className="mc-color-swatch" style={{ backgroundColor: color }} data-selected={selectedColor === color} aria-label={`Text color ${color}`} aria-pressed={selectedColor === color} title={color} onMouseDown={event => event.preventDefault()} onClick={() => editor.chain().focus().setColor(color).run()} />)}</div></div>
    </section>;
}
function RichBackgroundStudio({ style, onChange, document, imageUrl }: { style: PostStyle; onChange: (next: PostStyle) => void; document: RichNode | null; imageUrl: string | null }) {
    const fallbackDocument = document?.type === 'doc' ? document : { type: 'doc', content: [{ type: 'paragraph', content: [{ type: 'text', text: 'Your post preview' }] }] } as RichNode;
    const labels: Record<PostStyle['background'], string> = { canvas: 'Canvas', 'sage-grid': 'Sage grid', 'sunrise-wash': 'Sunrise', 'forest-dots': 'Forest dots', 'lavender-wave': 'Lavender wave' };
    return <div className="mc-preview-studio"><RichPostView document={fallbackDocument} style={style} />{imageUrl && <div className="mc-post-media mc-preview-media"><img src={imageUrl} alt="Selected post image preview" /></div>}<div className="mc-backgrounds" role="group" aria-label="Post background themes">{postStyles.map(item => <button key={item.background} type="button" className="mc-background-option" data-background={item.background} data-selected={item.background === style.background} aria-pressed={item.background === style.background} onClick={() => onChange({ ...style, background: item.background })}><span className="mc-background-swatch" /><span>{labels[item.background]}</span></button>)}</div></div>;
}
function MediaUploader({ uppy }: { uppy: Uppy<Record<string, unknown>, Record<string, unknown>> }) { return <div className="mc-uploader"><Dashboard uppy={uppy} hideUploadButton proudlyDisplayPoweredByUppy={false} height={175} note="JPEG, PNG, or WebP · up to 5 MB" /></div>; }
function MediaPreview({ file }: { file: File | null }) { return file ? <p className="mc-upload-note"><FileImage size={12} /> {file.name} is ready to be safely uploaded with this post.</p> : null; }
function PostAudienceSelector({ checked, onChange }: { checked: boolean; onChange: (checked: boolean) => void }) { return <label className="mc-anon"><input type="checkbox" checked={checked} onChange={e => onChange(e.target.checked)} />Post as Anonymous Student. Your identity remains available only to authorized moderation.</label>; }
function PublishControls({ busy, editing, isStudent = false, onCancel, onPublish }: { busy: boolean; editing: boolean; isStudent?: boolean; onCancel: () => void; onPublish: (anonymous: boolean) => void }) { return <div className="mc-dialog-footer"><button type="button" className="mc-button-secondary" onClick={onCancel}>Cancel</button><PostPublishAction busy={busy} editing={editing} isStudent={isStudent} onPublish={onPublish} /></div>; }
function LegacyPostStudioDialog({ feed, open, onOpenChange, editing, onPublished, onToast }: { feed: Feed; open: boolean; onOpenChange: (open: boolean) => void; editing: Post | null; onPublished: () => void; onToast: (message: string) => void }) {
    const [mode, setMode] = useState<'text' | 'visual'>(editing?.post_format === 'visual' ? 'visual' : 'text'); const [category, setCategory] = useState(editing?.category ?? 'general'); const [anonymous, setAnonymous] = useState(false); const [theme, setTheme] = useState('mint'); const [font, setFont] = useState('Georgia, serif'); const [support, setSupport] = useState(''); const [resource, setResource] = useState(''); const [busy, setBusy] = useState(false); const [error, setError] = useState<string | null>(null);
    const [draft, setDraft] = useState(editing?.message ?? '');
    const editor = useEditor({ extensions: [StarterKit], content: editing?.message ?? '', onUpdate: ({ editor: currentEditor }) => setDraft(currentEditor.getText({ blockSeparator: '\n' })), editorProps: { attributes: { class: 'mc-editor-content', 'aria-label': 'Write your community post' } } });
    const uppy = useMemo(() => new Uppy<Record<string, unknown>, Record<string, unknown>>({ restrictions: { maxNumberOfFiles: 1, maxFileSize: 5 * 1024 * 1024, allowedFileTypes: ['image/jpeg', 'image/png', 'image/webp'] }, autoProceed: false }), []);
    const [selectedFile, setSelectedFile] = useState<File | null>(null);
    useEffect(() => { const sync = () => setSelectedFile((uppy.getFiles()[0]?.data as File | undefined) ?? null); uppy.on('file-added', sync); uppy.on('file-removed', sync); return () => { uppy.off('file-added', sync); uppy.off('file-removed', sync); uppy.destroy(); }; }, [uppy]);
    useEffect(() => { if (!open) { uppy.cancelAll(); setSelectedFile(null); return; } setMode(editing?.post_format === 'visual' ? 'visual' : 'text'); setCategory(editing?.category ?? 'general'); setSupport(''); setResource(''); setAnonymous(false); setError(null); setDraft(editing?.message ?? ''); editor?.commands.setContent(editing?.message ?? ''); }, [open, editing, editor, uppy]);
    const publish = async () => { const text = editor?.getText({ blockSeparator: '\n' }).trim() ?? ''; if (text.length < 5) { setError('Write at least five characters before publishing.'); return; } setBusy(true); setError(null); try { const body = new FormData(); body.set('category', category); if (support) body.set('support_label', support); if (mode === 'visual') { body.set('post_format', 'visual'); body.set('visual_text', text.slice(0, 500)); body.set('visual_layout', JSON.stringify({ background: theme, font_size: 48, color: theme === 'forest' || theme === 'night' ? '#ffffff' : '#153f32', align: 'center', x: 50, y: 50 })); } else { body.set('message', text); if (resource) body.set('resource_id', resource); }
            if (feed.viewer.is_student && anonymous && !editing) body.set('is_anonymous', '1'); if (selectedFile) body.set('image', selectedFile);
            const url = editing ? `${feed.urls.image_base}/${editing.id}` : feed.urls.post; if (editing) body.set('_method', 'PUT'); const result = await requestJson<{ message?: string; is_approved?: boolean }>(url, { method: 'POST', body }); onOpenChange(false); onPublished(); onToast(result.message ?? (result.is_approved === false ? 'A private safety check is needed for this post.' : 'Your post is now live in Community Circle.'));
        } catch (caught) { setError(caught instanceof Error ? caught.message : 'Unable to publish this post.'); } finally { setBusy(false); } };
    const text = draft.trim();
    return <Dialog.Root open={open} onOpenChange={onOpenChange}><Dialog.Portal><Dialog.Overlay className="mc-dialog-overlay" /><Dialog.Content className="mc-dialog" aria-describedby="post-studio-description"><div className="mc-dialog-header"><div><div className="mc-eyebrow">{editing ? 'Edit your post' : 'Unified post studio'}</div><Dialog.Title>{editing ? 'Update your post' : 'Share with the Circle'}</Dialog.Title><Dialog.Description id="post-studio-description">Text, a private photo upload, and safe visual styling belong to one post. Video upload is not available yet.</Dialog.Description></div><Dialog.Close asChild><button className="mc-icon-button" aria-label="Close post studio"><X size={18} /></button></Dialog.Close></div><div className="mc-dialog-body">{error && <div className="mc-error" role="alert">{error}</div>}<div className="mc-field"><label>Post format</label><div style={{ display: 'flex', gap: 8 }}><button type="button" disabled={Boolean(editing)} className={mode === 'text' ? 'mc-button' : 'mc-button-secondary'} onClick={() => setMode('text')}>Text & photo</button><button type="button" disabled={Boolean(editing)} className={mode === 'visual' ? 'mc-button' : 'mc-button-secondary'} onClick={() => setMode('visual')}>Visual post</button></div>{editing && <span className="mc-upload-note">Post type remains fixed while editing so the original moderation and media path stay consistent.</span>}</div><div className="mc-studio-grid"><div><div className="mc-field"><label>Topic</label><select className="mc-select" value={category} onChange={e => setCategory(e.target.value)}>{feed.categories.map(item => <option value={item.key} key={item.key}>{item.label}</option>)}</select></div><div className="mc-field"><label>Your message</label><RichTextEditor editor={editor} /></div><div style={{ display: 'flex', gap: 8, alignItems: 'center', marginBottom: 14 }}><EmojiPicker onPick={emoji => editor?.chain().focus().insertContent(emoji).run()} /><span className="mc-muted">Formatting is sanitized to plain, safely-rendered community text when published.</span></div>{mode === 'text' && <><div className="mc-field"><label>Photo upload</label><MediaUploader uppy={uppy} /><MediaPreview file={selectedFile} /></div><p className="mc-upload-note"><Video size={12} /> Video posts are intentionally unavailable: no Laravel video-validation, storage, or playback path has been enabled.</p>{!editing && !feed.viewer.is_student && feed.shareable_resources.length > 0 && <div className="mc-field"><label>Approved wellness resource (optional)</label><select className="mc-select" value={resource} onChange={e => setResource(e.target.value)}><option value="">No resource attached</option>{feed.shareable_resources.map(item => <option key={item.id} value={item.id}>{item.title}</option>)}</select></div>}</>}</div><div><div className="mc-field"><label>{mode === 'visual' ? 'Visual preview' : 'Post preview'}</label>{mode === 'visual' ? <><BackgroundStudio theme={theme} onTheme={setTheme} text={text} font={font} /><div className="mc-field" style={{ marginTop: 14 }}><label>Preview typeface</label><FontPicker font={font} onChange={setFont} /><span className="mc-upload-note">The server uses the approved visual renderer; the typeface picker previews composition only.</span></div></> : <div className="mc-preview" style={{ background: '#f3f8f4', color: '#1f4534' }}><p style={{ fontFamily: font }}>{text || 'Your post preview'}</p></div>}</div><div className="mc-field"><label>What is this post for?</label><select className="mc-select" value={support} onChange={e => setSupport(e.target.value)}><option value="">No support label</option><option value="advice">Looking for advice</option><option value="encouragement">Need encouragement</option><option value="sharing">Just sharing</option><option value="listen">Someone to listen</option></select></div>{feed.viewer.is_student && !editing && <PostAudienceSelector checked={anonymous} onChange={setAnonymous} />}</div></div></div><PublishControls busy={busy} editing={Boolean(editing)} onCancel={() => onOpenChange(false)} onPublish={publish} /></Dialog.Content></Dialog.Portal></Dialog.Root>;
}

const defaultRichStyle: PostStyle = { background: 'canvas', font: 'jakarta', size: 'standard' };
function richDocumentFor(post: Post | null): RichNode {
    if (post?.rich_content?.type === 'doc') return post.rich_content;
    return { type: 'doc', content: [{ type: 'paragraph', content: post?.message ? [{ type: 'text', text: post.message }] : [] }] };
}
function blankComposition(background = 'mint'): VisualComposition { return { version: 2, width: 1080, height: 1350, background, layers: [] }; }
function emptyCaption(): RichNode { return { type: 'doc', content: [{ type: 'paragraph', content: [] }] }; }
function makePhotoLayer(width: number, height: number): CanvasLayer { const fit = Math.max(1080 / Math.max(1, width), 1350 / Math.max(1, height)); const w = width * fit; const h = height * fit; return { id: crypto.randomUUID(), type: 'image', x: (1080 - w) / 2, y: (1350 - h) / 2, width: w, height: h, rotation: 0, opacity: 1, effect: 'none' }; }
function compositionFromPost(post: Post | null): VisualComposition {
    if (post?.visual_layout?.version === 2) return JSON.parse(JSON.stringify(post.visual_layout)) as VisualComposition;
    const prior = (post?.visual_layout && typeof post.visual_layout === 'object' ? post.visual_layout : {}) as Record<string, unknown>;
    const bg = ['mint', 'ivory', 'forest', 'night', 'sunrise'].includes(String(prior.background)) ? String(prior.background) : 'mint';
    const layers: CanvasLayer[] = [];
    if (post?.source_image_url) layers.push({ id: crypto.randomUUID(), type: 'image', x: 0, y: 0, width: 1080, height: 1350, rotation: 0, opacity: 1, effect: 'none' });
    const text = String(post?.visual_text ?? post?.message ?? '').trim();
    if (text) layers.push({ id: crypto.randomUUID(), type: 'text', text, x: 115, y: 470, width: 850, height: 240, rotation: 0, opacity: 1, font: post?.post_style?.font ?? 'jakarta', font_size: Number(prior.font_size ?? 54), color: String(prior.color ?? (['forest', 'night'].includes(bg) ? '#ffffff' : '#173e32')), bold: false, italic: false, align: (prior.align as CanvasLayer['align']) ?? 'center', background_color: null });
    if (post?.post_format === 'rich' && post.rich_content) { const existingText = plainText(post.rich_content).trim(); if (existingText) layers.push({ id: crypto.randomUUID(), type: 'text', text: existingText.slice(0, 250), x: 100, y: 150, width: 880, height: 260, rotation: 0, opacity: 1, font: post.post_style?.font ?? 'jakarta', font_size: 42, color: '#173e32', bold: false, italic: false, align: 'left', background_color: null }); }
    return { version: 2, width: 1080, height: 1350, background: bg, layers };
}

function VisualPostStudioDialog({ feed, open, onOpenChange, editing, onPublished, onToast, onApply, initialFile, initialText, initialScene }: { feed: Feed; open: boolean; onOpenChange: (open: boolean) => void; editing: Post | null; onPublished: () => void; onToast: (message: string) => void; onApply?: (scene: VisualComposition, file: File | null, caption: RichNode) => void; initialFile?: File | null; initialText?: string; initialScene?: VisualComposition | null }) {
    const [scene, setScene] = useState<VisualComposition>(() => compositionFromPost(editing)); const sceneRef = useRef(scene); const undoStack = useRef<VisualComposition[]>([]); const redoStack = useRef<VisualComposition[]>([]);
    const textEditSession = useRef<{ id: string; text: string; scene: VisualComposition } | null>(null);
    const [selectedId, setSelectedId] = useState<string | null>(null); const [category, setCategory] = useState(editing?.category ?? 'general'); const [support, setSupport] = useState(editing?.support_label ?? ''); const [resource, setResource] = useState(String(editing?.resource?.id ?? ''));
    const [editTextId, setEditTextId] = useState<string | null>(null);
    const [busy, setBusy] = useState(false); const [error, setError] = useState<string | null>(null); const [pickerOpen, setPickerOpen] = useState(false); const [emojiOpen, setEmojiOpen] = useState(false); const [mobileEmojiOpen, setMobileEmojiOpen] = useState(false); const [preview, setPreview] = useState(false); const [zoom, setZoom] = useState(100);
    const [textMenu, setTextMenu] = useState<'font' | 'size' | 'color' | 'align' | 'background' | 'opacity' | null>(null); const [recentFonts, setRecentFonts] = useState<CommunityVisualFontId[]>([]);
    const textToolsRef = useRef<HTMLDivElement>(null); const textPopoverRef = useRef<HTMLDivElement>(null); const textMenuTriggerRef = useRef<HTMLButtonElement>(null);
    const [drawing, setDrawing] = useState(false); const [drawColor, setDrawColor] = useState('#f4c84e'); const [drawWidth, setDrawWidth] = useState(18); const [drawTool, setDrawTool] = useState<'pencil' | 'brush' | 'marker'>('brush');
    const [mobilePanel, setMobilePanel] = useState<'photo' | 'background' | 'caption' | 'layers' | 'text' | 'draw' | null>(null);
    const [captionDoc, setCaptionDoc] = useState<RichNode>(emptyCaption()); const [selectedFile, setSelectedFile] = useState<File | null>(null); const [objectUrl, setObjectUrl] = useState<string | null>(null); const attachedFile = useRef<File | null>(null);
    const uppy = useMemo(() => new Uppy<Record<string, unknown>, Record<string, unknown>>({ restrictions: { maxNumberOfFiles: 1, maxFileSize: 5 * 1024 * 1024, allowedFileTypes: ['image/jpeg', 'image/png', 'image/webp'] }, autoProceed: false }), []);
    const imageUrl = objectUrl ?? editing?.source_image_url ?? editing?.composition_image_url ?? null; const photo = useStageImage(imageUrl);
    const captionEditor = useEditor({ extensions: [StarterKit.configure({ heading: { levels: [2, 3] } }), TextStyleKit.configure({ backgroundColor: false, lineHeight: false }), TextAlign.configure({ types: ['paragraph', 'heading'], alignments: ['left', 'center', 'right'], defaultAlignment: 'left' })], content: emptyCaption(), onUpdate: ({ editor: current }) => setCaptionDoc(current.getJSON() as RichNode), editorProps: { attributes: { id: 'community-post-caption', class: 'mc-editor-content', 'aria-label': 'Optional post caption' } } });
    const selected = scene.layers.find(layer => layer.id === selectedId) ?? null;
    const commit = useCallback((next: VisualComposition) => { undoStack.current = [...undoStack.current.slice(-39), sceneRef.current]; redoStack.current = []; sceneRef.current = next; setScene(next); }, []);
    const patchLayer = useCallback((id: string, patch: Partial<CanvasLayer>) => commit({ ...sceneRef.current, layers: sceneRef.current.layers.map(layer => layer.id === id ? { ...layer, ...patch } : layer) }), [commit]);
    const finishTextEditing = useCallback(() => {
        const session = textEditSession.current;
        if (!session) return;
        const currentText = sceneRef.current.layers.find(layer => layer.id === session.id && layer.type === 'text')?.text ?? '';
        if (currentText !== session.text) {
            undoStack.current = [...undoStack.current.slice(-39), session.scene];
            redoStack.current = [];
        }
        textEditSession.current = null;
    }, []);
    const beginTextEditing = useCallback((id: string) => {
        if (textEditSession.current?.id === id) return;
        finishTextEditing();
        const layer = sceneRef.current.layers.find(item => item.id === id && item.type === 'text');
        if (!layer) return;
        textEditSession.current = { id, text: layer.text ?? '', scene: structuredClone(sceneRef.current) };
    }, [finishTextEditing]);
    const updateTextDraft = useCallback((id: string, text: string) => {
        if (textEditSession.current?.id !== id) beginTextEditing(id);
        const current = sceneRef.current;
        const next = { ...current, layers: current.layers.map(layer => layer.id === id && layer.type === 'text' ? { ...layer, text } : layer) };
        sceneRef.current = next;
        setScene(next);
    }, [beginTextEditing]);
    const cancelTextEditing = useCallback((id: string) => {
        const session = textEditSession.current;
        if (session?.id === id) {
            sceneRef.current = session.scene;
            setScene(session.scene);
            textEditSession.current = null;
        }
        setEditTextId(null);
    }, []);
    const chooseVisualFont = useCallback(async (fontId: CommunityVisualFontId) => {
        if (!selected || selected.type !== 'text') return;
        const font = communityVisualFontsById[fontId];
        const italic = Boolean(selected.italic && font.styles.includes('italic'));
        setError(null);
        try {
            await loadCommunityVisualFont(fontId);
            if (italic) await loadCommunityVisualFont(fontId, true);
            patchLayer(selected.id, { font: fontId, italic });
            setRecentFonts(current => [fontId, ...current.filter(id => id !== fontId)].slice(0, 6));
            setTextMenu(null);
            textMenuTriggerRef.current?.focus({ preventScroll: true });
        } catch (caught) {
            setError(caught instanceof Error ? caught.message : `Unable to load ${font.name}.`);
        }
    }, [patchLayer, selected]);
    const toggleTextMenu = (menu: NonNullable<typeof textMenu>, trigger: HTMLButtonElement) => {
        if (textMenu === menu) {
            setTextMenu(null);
            return;
        }
        textMenuTriggerRef.current = trigger;
        setTextMenu(menu);
    };
    useEffect(() => {
        if (!textMenu) return;
        const focusTarget = textMenu === 'font'
            ? textPopoverRef.current?.querySelector<HTMLElement>('#community-font-search')
            : textPopoverRef.current?.querySelector<HTMLElement>('.mc-mobile-text-popover-heading button');
        focusTarget?.focus({ preventScroll: true });
        const closeOnOutsidePointer = (event: PointerEvent) => {
            const target = event.target;
            if (!(target instanceof Node) || textToolsRef.current?.contains(target) || textPopoverRef.current?.contains(target)) return;
            setTextMenu(null);
        };
        document.addEventListener('pointerdown', closeOnOutsidePointer);
        return () => document.removeEventListener('pointerdown', closeOnOutsidePointer);
    }, [textMenu]);
    useEffect(() => { const sync = () => setSelectedFile((uppy.getFiles()[0]?.data as File | undefined) ?? null); uppy.on('file-added', sync); uppy.on('file-removed', sync); return () => { uppy.off('file-added', sync); uppy.off('file-removed', sync); uppy.destroy(); }; }, [uppy]);
    useEffect(() => { if (!selectedFile) { setObjectUrl(null); attachedFile.current = null; return; } const next = URL.createObjectURL(selectedFile); setObjectUrl(next); return () => URL.revokeObjectURL(next); }, [selectedFile]);
    useEffect(() => {
        if (!selectedFile || !photo || attachedFile.current === selectedFile) return;
        const oldIndex = sceneRef.current.layers.findIndex(layer => layer.type === 'image');
        const old = oldIndex >= 0 ? sceneRef.current.layers[oldIndex] : null;
        if (!old && sceneRef.current.layers.length >= 12) {
            setError('A composition can contain up to 12 layers.');
            uppy.getFiles().forEach(file => uppy.removeFile(file.id));
            setSelectedFile(null); attachedFile.current = null;
            return;
        }
        const image = old ? { ...old } : makePhotoLayer(photo.naturalWidth, photo.naturalHeight);
        const remaining = sceneRef.current.layers.filter(layer => layer.type !== 'image');
        const layers = old ? [...remaining.slice(0, oldIndex), image, ...remaining.slice(oldIndex)] : [image, ...remaining];
        commit({ ...sceneRef.current, layers }); setSelectedId(image.id); attachedFile.current = selectedFile;
    }, [selectedFile, photo, commit, uppy]);
    useEffect(() => { if (selectedFile || editing?.source_image_url || editing?.composition_image_url) return; const imageLayer = sceneRef.current.layers.find(layer => layer.type === 'image'); if (!imageLayer) return; const next = { ...sceneRef.current, layers: sceneRef.current.layers.filter(layer => layer.id !== imageLayer.id) }; commit(next); setSelectedId(next.layers.at(-1)?.id ?? null); }, [selectedFile, editing, commit]);
    useEffect(() => {
        if (!open) { uppy.cancelAll(); uppy.getFiles().forEach(file => uppy.removeFile(file.id)); setSelectedFile(null); return; }
        const next = initialScene ? structuredClone(initialScene) : compositionFromPost(editing);
        const blockedInitialText = !initialScene && !editing && Boolean(initialText?.trim()) && !initialFile && next.layers.length >= 12;
        if (!initialScene && !editing && initialText?.trim() && !initialFile && !blockedInitialText) next.layers.push({ id: crypto.randomUUID(), type: 'text', text: initialText.trim().slice(0, 250), x: 115, y: 470, width: 850, height: 240, rotation: 0, opacity: 1, font: 'jakarta', font_size: 54, color: '#173e32', bold: false, italic: false, align: 'center', background_color: null });
        sceneRef.current = next; setScene(next); undoStack.current = []; redoStack.current = []; textEditSession.current = null; setSelectedId(next.layers.at(-1)?.id ?? null); setEditTextId(null); setCategory(editing?.category ?? 'general'); setSupport(editing?.support_label ?? ''); setResource(String(editing?.resource?.id ?? '')); setError(blockedInitialText ? 'A composition can contain up to 12 layers.' : null); setPreview(false); setZoom(100); setDrawing(false); setMobilePanel(null); setTextMenu(null); setRecentFonts([]);
        uppy.cancelAll(); uppy.getFiles().forEach(file => uppy.removeFile(file.id)); setSelectedFile(null); attachedFile.current = null;
        if (initialFile && !editing) uppy.addFile({ name: initialFile.name, type: initialFile.type, data: initialFile });
        const caption = editing?.rich_content?.type === 'doc' ? editing.rich_content : (editing?.post_format === 'rich' ? richDocumentFor(editing) : emptyCaption()); setCaptionDoc(caption); captionEditor?.commands.setContent(caption);
    }, [open, editing, uppy]);
    const undo = () => { const prior = undoStack.current.pop(); if (!prior) return; redoStack.current.push(sceneRef.current); sceneRef.current = prior; setScene(prior); };
    const redo = () => { const next = redoStack.current.pop(); if (!next) return; undoStack.current.push(sceneRef.current); sceneRef.current = next; setScene(next); };
    const addText = () => {
        if (sceneRef.current.layers.length >= 12) { setError('A composition can contain up to 12 layers.'); return; }
        const layer: CanvasLayer = { id: crypto.randomUUID(), type: 'text', text: '', x: 150, y: 500, width: 780, height: 220, rotation: 0, opacity: 1, font: 'jakarta', font_size: 56, color: ['forest', 'night'].includes(sceneRef.current.background) ? '#ffffff' : '#173e32', bold: true, italic: false, align: 'center', background_color: null };
        commit({ ...sceneRef.current, layers: [...sceneRef.current.layers, layer] }); setSelectedId(layer.id); setEditTextId(layer.id); setDrawing(false); setMobilePanel('text'); setTextMenu(null); setError(null);
    };
    const addStroke = (points: number[]) => {
        if (sceneRef.current.layers.length >= 12) { setError('A composition can contain up to 12 layers.'); return; }
        if (points.length < 4) return;
        const xs = points.filter((_, index) => index % 2 === 0); const ys = points.filter((_, index) => index % 2 === 1);
        const x = Math.min(...xs); const y = Math.min(...ys); const maxX = Math.max(...xs); const maxY = Math.max(...ys);
        const layer: CanvasLayer = { id: crypto.randomUUID(), type: 'draw', x, y, width: Math.max(32, maxX - x), height: Math.max(32, maxY - y), rotation: 0, opacity: drawTool === 'marker' ? 0.48 : 1, points: points.map((point, index) => point - (index % 2 === 0 ? x : y)), stroke: drawColor, stroke_width: drawTool === 'pencil' ? Math.min(drawWidth, 10) : drawTool === 'marker' ? Math.min(drawWidth * 1.5, 64) : drawWidth, draw_style: drawTool };
        commit({ ...sceneRef.current, layers: [...sceneRef.current.layers, layer] }); setSelectedId(layer.id); setDrawing(true); setMobilePanel('draw');
    };
    const addSticker = useCallback(async (emoji: string) => {
        setError(null);
        try { await loadTwemojiImage(emoji); }
        catch { setError('That emoji is not available as a local sticker yet. Choose another supported emoji.'); return; }
        if (sceneRef.current.layers.length >= 12) { setError('A composition can contain up to 12 layers.'); return; }
        const layer: CanvasLayer = { id: crypto.randomUUID(), type: 'sticker', emoji, x: 470, y: 200, width: 140, height: 140, rotation: 0, opacity: 1 };
        commit({ ...sceneRef.current, layers: [...sceneRef.current.layers, layer] }); setSelectedId(layer.id); setEmojiOpen(false); setMobileEmojiOpen(false); setDrawing(false); setMobilePanel(null); onToast('Color sticker added to the canvas.');
    }, [commit, onToast]);
    const deleteLayer = (id: string) => { const removed = sceneRef.current.layers.find(layer => layer.id === id); const next = { ...sceneRef.current, layers: sceneRef.current.layers.filter(layer => layer.id !== id) }; commit(next); setSelectedId(next.layers.at(-1)?.id ?? null); if (removed?.type === 'image' && selectedFile) { uppy.getFiles().forEach(file => uppy.removeFile(file.id)); setSelectedFile(null); attachedFile.current = null; } };
    const reorder = (id: string, direction: -1 | 1) => { const layers = [...sceneRef.current.layers]; const index = layers.findIndex(layer => layer.id === id); const other = index + direction; if (index < 0 || other < 0 || other >= layers.length) return; [layers[index], layers[other]] = [layers[other], layers[index]]; commit({ ...sceneRef.current, layers }); };
    const removePhoto = () => { uppy.getFiles().forEach(file => uppy.removeFile(file.id)); const next = { ...sceneRef.current, layers: sceneRef.current.layers.filter(layer => layer.type !== 'image') }; commit(next); setSelectedFile(null); attachedFile.current = null; setSelectedId(next.layers.at(-1)?.id ?? null); };
    const changeZoom = (value: number) => { const photoLayer = sceneRef.current.layers.find(layer => layer.id === selectedId && layer.type === 'image'); if (!photoLayer) { setZoom(value); return; } const ratio = value / Math.max(zoom, 1); const width = photoLayer.width * ratio; const height = photoLayer.height * ratio; const center = layerCenter(photoLayer); const position = layerPositionForCenter(center.x, center.y, width, height, photoLayer.rotation); const bounded = keepLayerReachable(position.x, position.y, width, height, photoLayer.rotation, sceneRef.current.width, sceneRef.current.height); patchLayer(photoLayer.id, { ...bounded, width, height }); setZoom(value); };
    const changeSelectedSize = (value: number) => {
        if (!selected || selected.type === 'draw') return;
        const width = selected.type === 'sticker' ? Math.min(512, Math.max(32, value)) : Math.max(32, value);
        const ratio = width / Math.max(selected.width, 1); const height = selected.type === 'sticker' ? width : selected.height * ratio;
        const center = layerCenter(selected); const position = layerPositionForCenter(center.x, center.y, width, height, selected.rotation);
        const bounded = keepLayerReachable(position.x, position.y, width, height, selected.rotation, sceneRef.current.width, sceneRef.current.height);
        const patch: Partial<CanvasLayer> = { ...bounded, width, height };
        if (selected.type === 'text') patch.font_size = Math.max(18, Math.min(128, Math.round((selected.font_size ?? 36) * ratio)));
        patchLayer(selected.id, patch);
    };
    const changeSelectedRotation = (rotation: number) => {
        if (!selected || selected.type === 'draw') return;
        const center = layerCenter(selected); const position = layerPositionForCenter(center.x, center.y, selected.width, selected.height, rotation);
        patchLayer(selected.id, { ...keepLayerReachable(position.x, position.y, selected.width, selected.height, rotation, sceneRef.current.width, sceneRef.current.height), rotation });
    };
    const nudgeSelected = (dx: number, dy: number) => {
        if (!selected) return;
        const position = keepLayerReachable(selected.x + dx, selected.y + dy, selected.width, selected.height, selected.rotation, sceneRef.current.width, sceneRef.current.height);
        patchLayer(selected.id, position);
    };
    const move = (id: string, patch: Partial<CanvasLayer>) => patchLayer(id, patch);
    const selectLayer = (id: string | null) => {
        finishTextEditing();
        setTextMenu(null);
        setSelectedId(id);
        setEditTextId(null);
        const layer = sceneRef.current.layers.find(item => item.id === id);
        setMobilePanel(layer?.type === 'text' ? 'text' : layer?.type === 'image' ? 'photo' : layer ? 'layers' : null);
        setDrawing(false);
    };
    const publish = async (postAnonymously = false) => {
        if (!sceneRef.current.layers.length) { setError('Add a photo, text, sticker, or drawing to the canvas before publishing.'); return; }
        const current = sceneRef.current;
        const layers = current.layers
            .filter(layer => layer.type !== 'text' || (layer.text ?? '').trim() !== '')
            .map(layer => {
                if (layer.type !== 'sticker') return layer;
                const size = Math.max(32, Math.min(512, Math.max(layer.width, layer.height)));
                return {
                    ...layer,
                    x: layer.x + (layer.width - size) / 2,
                    y: layer.y + (layer.height - size) / 2,
                    width: size,
                    height: size,
                };
            });
        if (!layers.length) { setError('Add text to the empty text layer or delete it before publishing.'); return; }
        if (layers.length > 12) { setError('A composition can contain up to 12 layers. Remove a layer before publishing.'); return; }
        const visualText = layers.filter(layer => layer.type === 'text').map(layer => (layer.text ?? '').trim()).join('\n');
        if (visualText.length > 1500) { setError('The combined text is too long. Shorten it before publishing.'); return; }
        const composition = { ...current, layers };
        finishTextEditing();
        const caption = (captionEditor?.getJSON() as RichNode | undefined) ?? captionDoc; const captionText = plainText(caption).trim(); setBusy(true); setError(null);
        try {
            await loadCompositionFonts(layers);
            if (onApply && !editing) { onApply(composition, selectedFile, caption); return; }
            const body = new FormData(); body.set('post_format', 'visual'); body.set('category', category); body.set('visual_text', visualText.slice(0, 2000)); body.set('visual_layout', JSON.stringify(composition));
            if (captionText) body.set('visual_caption', JSON.stringify(caption)); if (support) body.set('support_label', support); body.set('resource_id', resource); if (feed.viewer.is_student && postAnonymously && !editing) body.set('is_anonymous', '1'); if (selectedFile) body.set('image', selectedFile);
            const url = editing ? `${feed.urls.image_base}/${editing.id}` : feed.urls.post; if (editing) body.set('_method', 'PUT'); const result = await requestJson<{ message?: string; is_approved?: boolean }>(url, { method: 'POST', body }); onOpenChange(false); onPublished(); onToast(result.message ?? (result.is_approved === false ? 'A private safety check is needed for this post.' : 'Your post is now live in Community Circle.'));
        } catch (caught) { setError(caught instanceof Error ? caught.message : 'Unable to publish this composition.'); } finally { setBusy(false); }
    };
    const exitEditor = () => {
        if (busy) return;
        if (undoStack.current.length > 0 && !window.confirm('Discard changes in the visual editor? Your post text will be kept.')) return;
        onOpenChange(false);
    };
    return <Dialog.Root open={open} onOpenChange={value => { if (!value) exitEditor(); }}><Dialog.Portal><Dialog.Overlay className="mc-dialog-overlay" /><Dialog.Content className="mc-dialog mc-creative-dialog" aria-describedby="post-studio-description" onInteractOutside={event => event.preventDefault()} onEscapeKeyDown={event => { if (textMenu) { event.preventDefault(); setTextMenu(null); textMenuTriggerRef.current?.focus({ preventScroll: true }); } else if (editTextId || document.querySelector('.mc-canvas-text-editor')) { event.preventDefault(); } }}>
        <header className="mc-dialog-header mc-creative-header"><div className="mc-creative-heading"><div className="mc-eyebrow">Community Circle</div><Dialog.Title>{editing ? 'Edit visual post' : 'Edit visual'}</Dialog.Title><Dialog.Description id="post-studio-description">Drag to arrange your image or text. Your changes return to the post composer.</Dialog.Description></div><div className="mc-creative-identity"><span>{feed.viewer.name.slice(0, 1).toUpperCase()}</span><strong>{feed.viewer.name}</strong><button className="mc-icon-button" type="button" aria-label={onApply ? "Cancel visual editing" : "Close post studio"} onClick={exitEditor}><X size={18} /></button></div></header>
        <div className="mc-dialog-body mc-creative-body">{error && <div role="alert" className="mc-error">{error}</div>}
            <div className="mc-creative-layout" data-mobile-panel={mobilePanel ?? 'none'}>
                <section className="mc-creative-workspace">
                    <div className="mc-creative-mobile-actions" role="group" aria-label="Quick editing actions">
                        <button type="button" className="mc-tool-button" aria-label="Undo" title="Undo" onClick={undo} disabled={!undoStack.current.length}><Undo2 size={17} /></button>
                        <button type="button" className="mc-tool-button" aria-label="Redo" title="Redo" onClick={redo} disabled={!redoStack.current.length}><Redo2 size={17} /></button>
                        <button type="button" className="mc-tool-button" aria-label="Delete selected layer" title="Delete selected layer" onClick={() => selected && deleteLayer(selected.id)} disabled={!selected || preview || busy}><Trash2 size={17} /></button>
                        <button type="button" className="mc-tool-button" aria-label="Cancel visual editing" title="Cancel visual editing" onClick={exitEditor} disabled={busy}><X size={17} /></button>
                        <button type="button" className="mc-tool-button" aria-label={preview ? 'Return to editing' : 'Preview post'} title={preview ? 'Return to editing' : 'Preview post'} aria-pressed={preview} data-selected={preview} onClick={() => setPreview(value => !value)}>{preview ? <EyeOff size={17} /> : <Eye size={17} />}</button>
                        {onApply ? <button type="button" className="mc-button mc-publish-tool" onClick={() => void publish()} disabled={busy}>Apply changes</button> : <PostPublishAction busy={busy} editing={Boolean(editing)} isStudent={feed.viewer.is_student} onPublish={publish} />}
                    </div>
                    <div className="mc-creative-tool-rail">
                    <div className="mc-creative-toolbar" role="group" aria-label="Visual composition tools">
                        <button type="button" className="mc-tool-button" aria-label="Add photo" title="Add photo" onClick={() => { setDrawing(false); setMobilePanel(null); setPickerOpen(true); }}><ImagePlus size={17} />Add Photo</button>
                        <button type="button" className="mc-tool-button" aria-label="Add text and open text controls" title="Add text" aria-expanded={mobilePanel === 'text'} aria-controls="community-layer-panel" data-selected={mobilePanel === 'text'} onClick={addText}><Plus size={17} />Add Text</button>
                        <Popover.Root open={emojiOpen} onOpenChange={setEmojiOpen}><Popover.Trigger asChild><button type="button" className="mc-tool-button" aria-label="Add emoji sticker" title="Add emoji sticker"><Smile size={17} />Sticker</button></Popover.Trigger><Popover.Portal><Popover.Content className="mc-emoji-popover mc-emoji-mart-popover" side="left" align="center" sideOffset={7} collisionPadding={12}><EmojiMartPicker onPick={addSticker} /></Popover.Content></Popover.Portal></Popover.Root>
                        <button type="button" className="mc-tool-button" aria-label="Draw on canvas" title="Draw" aria-pressed={drawing} data-selected={drawing} onClick={() => { const next = !drawing; setDrawing(next); setMobilePanel(next ? 'draw' : null); }}><Brush size={17} />Draw</button>
                        <button type="button" className="mc-tool-button" aria-label="Canvas background" title="Background" aria-pressed={mobilePanel === 'background'} data-selected={mobilePanel === 'background'} onClick={() => { setMobilePanel(value => value === 'background' ? null : 'background'); setDrawing(false); }}><Sprout size={17} />Background</button>
                        <button type="button" className="mc-tool-button" aria-label="Photo effects" title="Photo effects" disabled={!scene.layers.some(layer => layer.type === 'image')} aria-pressed={mobilePanel === 'photo'} data-selected={mobilePanel === 'photo'} onClick={() => { const photoLayer = sceneRef.current.layers.find(layer => layer.type === 'image'); if (photoLayer) setSelectedId(photoLayer.id); setMobilePanel(value => value === 'photo' ? null : 'photo'); setDrawing(false); }}><SlidersHorizontal size={17} />Effects</button>
                        <button type="button" className="mc-tool-button" aria-label="Caption" title="Caption" aria-pressed={mobilePanel === 'caption'} data-selected={mobilePanel === 'caption'} onClick={() => { setMobilePanel(value => value === 'caption' ? null : 'caption'); setDrawing(false); }}><MessageCircle size={17} />Caption</button>
                        <button type="button" className="mc-tool-button" aria-label="Layers" title="Layers" aria-expanded={mobilePanel === 'layers'} aria-controls="community-layer-panel" data-selected={mobilePanel === 'layers'} onClick={() => { setMobilePanel(value => value === 'layers' ? null : 'layers'); setDrawing(false); }}><Layers size={17} />Layers</button>
                        <button type="button" className="mc-tool-button" aria-label="Undo" title="Undo" onClick={undo} disabled={!undoStack.current.length}><Undo2 size={16} />Undo</button>
                        <button type="button" className="mc-tool-button" aria-label="Redo" title="Redo" onClick={redo} disabled={!redoStack.current.length}><Redo2 size={16} />Redo</button>
                    </div>
                    <div className="mc-creative-quick-actions" role="group" aria-label="Post actions">
                        <button type="button" className="mc-tool-button" aria-label="Cancel visual editing" title="Cancel visual editing" onClick={exitEditor} disabled={busy}><X size={17} /></button>
                        <button type="button" className="mc-tool-button" aria-label="Delete selected layer" title="Delete selected layer" onClick={() => selected && deleteLayer(selected.id)} disabled={!selected || preview || busy}><Trash2 size={17} /></button>
                        <button type="button" className="mc-tool-button" aria-label={preview ? 'Return to editing' : 'Preview post'} title={preview ? 'Return to editing' : 'Preview post'} aria-pressed={preview} data-selected={preview} onClick={() => setPreview(value => !value)}>{preview ? <EyeOff size={17} /> : <Eye size={17} />}</button>
                        {onApply ? <button type="button" className="mc-button mc-publish-tool" onClick={() => void publish()} disabled={busy}>Apply changes</button> : <PostPublishAction busy={busy} editing={Boolean(editing)} isStudent={feed.viewer.is_student} onPublish={publish} />}
                    </div>
                    </div>
                    <div className="mc-creative-canvas-wrap" role="group" aria-label="Editable post canvas. Drag to draw when Draw is active. Use the layer list to select objects; arrow keys move layers, Delete removes one, and Control or Command plus Z undoes." tabIndex={preview ? -1 : 0} onKeyDown={event => { if (event.target !== event.currentTarget) return; if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'z') { event.preventDefault(); event.shiftKey ? redo() : undo(); } else if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'y') { event.preventDefault(); redo(); } else if ((event.key === 'Delete' || event.key === 'Backspace') && selectedId) { event.preventDefault(); deleteLayer(selectedId); } else if (selected && ['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].includes(event.key)) { event.preventDefault(); const step = event.shiftKey ? 12 : 4; patchLayer(selected.id, { x: selected.x + (event.key === 'ArrowLeft' ? -step : event.key === 'ArrowRight' ? step : 0), y: selected.y + (event.key === 'ArrowUp' ? -step : event.key === 'ArrowDown' ? step : 0) }); } }}>
                        <CompositionCanvas layout={scene} imageUrl={imageUrl} editable={!preview} selectedId={preview ? null : selectedId} editTextId={editTextId} onEditStart={beginTextEditing} onEditEnd={() => { finishTextEditing(); setEditTextId(null); }} onEditCancel={cancelTextEditing} onTextChange={updateTextDraft} onSelect={preview || drawing ? undefined : selectLayer} onUpdate={preview ? undefined : move} drawing={drawing && !preview} drawColor={drawColor} drawWidth={drawWidth} onDraw={addStroke} />
                        {!preview && mobilePanel === 'text' && !editTextId && <div ref={textToolsRef} className="mc-mobile-text-tools" role="group" aria-label="Text editing tools">
                            <button type="button" aria-label="Edit text" title="Edit text" disabled={selected?.type !== 'text'} onClick={() => { setTextMenu(null); if (selected?.type === 'text') setEditTextId(selected.id); }}><Pencil size={19} /></button>
                            <button type="button" aria-label="Add text" title={scene.layers.length >= 12 ? 'Composition limit reached: 12 layers' : 'Add text'} disabled={scene.layers.length >= 12} onClick={() => { setTextMenu(null); addText(); }}><Plus size={20} /></button>
                            <button type="button" aria-label="Font family" title="Font family" aria-expanded={textMenu === 'font'} aria-controls={textMenu === 'font' ? 'community-text-controls' : undefined} disabled={selected?.type !== 'text'} onClick={event => toggleTextMenu('font', event.currentTarget)}><CaseSensitive size={20} /></button>
                            <button type="button" aria-label="Font size" title="Font size" aria-expanded={textMenu === 'size'} aria-controls={textMenu === 'size' ? 'community-text-controls' : undefined} disabled={selected?.type !== 'text'} onClick={event => toggleTextMenu('size', event.currentTarget)}><ALargeSmall size={19} /></button>
                            <button type="button" aria-label="Text color" title="Text color" aria-expanded={textMenu === 'color'} aria-controls={textMenu === 'color' ? 'community-text-controls' : undefined} disabled={selected?.type !== 'text'} onClick={event => toggleTextMenu('color', event.currentTarget)}><Palette size={18} /></button>
                            <button type="button" aria-label="Bold" title="Bold" aria-pressed={Boolean(selected?.type === 'text' && selected.bold)} disabled={selected?.type !== 'text' || (selected.type === 'text' && Math.max(...communityVisualFontsById[selected.font ?? 'jakarta'].weights) < 700)} data-selected={Boolean(selected?.type === 'text' && selected.bold)} onClick={() => { setTextMenu(null); if (selected?.type === 'text') patchLayer(selected.id, { bold: !selected.bold }); }}><Bold size={18} /></button>
                            <button type="button" aria-label="Italic" title="Italic" aria-pressed={Boolean(selected?.type === 'text' && selected.italic)} disabled={selected?.type !== 'text' || (selected.type === 'text' && !communityVisualFontsById[selected.font ?? 'jakarta'].styles.includes('italic'))} data-selected={Boolean(selected?.type === 'text' && selected.italic)} onClick={() => { setTextMenu(null); if (selected?.type === 'text') patchLayer(selected.id, { italic: !selected.italic }); }}><Italic size={18} /></button>
                            <button type="button" aria-label="Text alignment" title="Text alignment" aria-expanded={textMenu === 'align'} aria-controls={textMenu === 'align' ? 'community-text-controls' : undefined} disabled={selected?.type !== 'text'} onClick={event => toggleTextMenu('align', event.currentTarget)}><AlignCenter size={18} /></button>
                            <button type="button" aria-label="Text background" title="Text background" aria-expanded={textMenu === 'background'} aria-controls={textMenu === 'background' ? 'community-text-controls' : undefined} disabled={selected?.type !== 'text'} onClick={event => toggleTextMenu('background', event.currentTarget)}><Highlighter size={18} /></button>
                            <button type="button" aria-label="Text opacity" title="Text opacity" aria-expanded={textMenu === 'opacity'} aria-controls={textMenu === 'opacity' ? 'community-text-controls' : undefined} disabled={selected?.type !== 'text'} onClick={event => toggleTextMenu('opacity', event.currentTarget)}><SlidersHorizontal size={18} /></button>
                            <button type="button" aria-label="Delete text" title="Delete text" disabled={selected?.type !== 'text'} onClick={() => { setTextMenu(null); if (selected?.type === 'text') deleteLayer(selected.id); }}><Trash2 size={18} /></button>
                        </div>}
                        {!preview && mobilePanel === 'text' && !editTextId && textMenu && selected?.type === 'text' && <div id="community-text-controls" ref={textPopoverRef} className="mc-mobile-text-popover" role="region" aria-label={`${textMenu} controls`}>
                            <div className="mc-mobile-text-popover-heading"><strong>{textMenu === 'font' ? 'Font family' : textMenu === 'size' ? 'Font size' : textMenu === 'color' ? 'Text color' : textMenu === 'align' ? 'Alignment' : textMenu === 'background' ? 'Text background' : 'Text opacity'}</strong><button type="button" aria-label="Close text controls" onClick={() => { setTextMenu(null); textMenuTriggerRef.current?.focus({ preventScroll: true }); }}><X size={15} /></button></div>
                            {textMenu === 'font' && <VisualFontPicker value={selected.font ?? 'jakarta'} recent={recentFonts} onSelect={font => void chooseVisualFont(font)} />}
                            {textMenu === 'size' && <label className="mc-context-slider"><span>Size <strong>{selected.font_size ?? 36}px</strong></span><input aria-label="Text size" type="range" min="18" max="128" step="2" value={selected.font_size ?? 36} onChange={event => patchLayer(selected.id, { font_size: Number(event.target.value) })} /></label>}
                            {textMenu === 'color' && <div className="mc-context-colors"><div role="group" aria-label="Text color">{textColors.map(color => <button key={color} type="button" className="mc-color-swatch" style={{ background: color }} aria-label={`Text color ${color}`} aria-pressed={selected.color === color} data-selected={selected.color === color} onClick={() => patchLayer(selected.id, { color })} />)}</div><label>Custom<input aria-label="Custom text color" type="color" value={selected.color ?? '#173e32'} onChange={event => patchLayer(selected.id, { color: event.target.value })} /></label></div>}
                            {textMenu === 'align' && <div className="mc-context-align" role="group" aria-label="Text alignment">{([{ value: 'left', Icon: AlignLeft }, { value: 'center', Icon: AlignCenter }, { value: 'right', Icon: AlignRight }] as const).map(({ value, Icon }) => <button key={value} type="button" aria-label={`Align ${value}`} aria-pressed={(selected.align ?? 'left') === value} data-selected={(selected.align ?? 'left') === value} onClick={() => patchLayer(selected.id, { align: value })}><Icon size={19} /></button>)}</div>}
                            {textMenu === 'background' && <div className="mc-context-background" role="group" aria-label="Text background">{[{ value: '', label: 'None' }, { value: '#103f32', label: 'Forest' }, { value: '#ffffff', label: 'White' }, { value: '#e8bb45', label: 'Gold' }, { value: '#172d39', label: 'Deep blue' }].map(item => <button key={item.label} type="button" aria-pressed={(selected.background_color ?? '') === item.value} data-selected={(selected.background_color ?? '') === item.value} onClick={() => patchLayer(selected.id, { background_color: item.value || null })}>{item.label}</button>)}</div>}
                            {textMenu === 'opacity' && <label className="mc-context-slider"><span>Opacity <strong>{Math.round(selected.opacity * 100)}%</strong></span><input aria-label="Text opacity" type="range" min="10" max="100" value={Math.round(selected.opacity * 100)} onChange={event => patchLayer(selected.id, { opacity: Number(event.target.value) / 100 })} /></label>}
                        </div>}
                        {scene.layers.length === 0 && <div className="mc-canvas-empty"><ImagePlus size={26} /><strong>Your post canvas</strong><span>Add a photo, text, sticker, or drawing.</span></div>}{preview && <span className="mc-canvas-preview-label">Post preview</span>}
                    </div>
                {!preview && selected?.type === 'image' && <div className="mc-crop-control">
                    <label htmlFor="community-photo-zoom"><span>Crop and zoom</span><strong>{zoom}%</strong></label>
                    <input id="community-photo-zoom" type="range" min="70" max="220" step="5" value={zoom} onChange={event => changeZoom(Number(event.target.value))} />
                    <label htmlFor="community-photo-size"><span>Layer size</span><strong>{Math.round(selected.width)}px</strong></label>
                    <input id="community-photo-size" type="range" min="32" max="2160" step="4" value={Math.min(2160, Math.round(selected.width))} onChange={event => changeSelectedSize(Number(event.target.value))} />
                    <label htmlFor="community-photo-rotation"><span>Rotation</span><strong>{Math.round(selected.rotation)}°</strong></label>
                    <input id="community-photo-rotation" type="range" min="-180" max="180" step="1" value={Math.max(-180, Math.min(180, Math.round(selected.rotation)))} onChange={event => changeSelectedRotation(Number(event.target.value))} />
                    <small>Drag to reposition. Pinch or use the controls to resize and rotate.</small>
                    <div className="mc-photo-effects" role="group" aria-label="Photo effects">{(['none', 'mono', 'warm'] as const).map(effect => <button type="button" key={effect} data-selected={(selected.effect ?? 'none') === effect} aria-pressed={(selected.effect ?? 'none') === effect} onClick={() => patchLayer(selected.id, { effect })}>{effect === 'none' ? 'Original' : effect === 'mono' ? 'Mono' : 'Warm'}</button>)}</div>
                    <button type="button" className="mc-text-button" onClick={removePhoto}>Remove photo</button>
                </div>}
                    {!preview && mobilePanel === 'draw' && <section className="mc-draw-panel" aria-label="Drawing tools"><div className="mc-draw-panel-heading"><strong>Draw</strong><span>{drawWidth}px</span><button type="button" className="mc-icon-button" aria-label="Done drawing" onClick={() => { setDrawing(false); setMobilePanel(null); }}><Check size={16} /></button></div><div className="mc-draw-modes" role="group" aria-label="Brush type"><button type="button" data-selected={drawTool === 'pencil'} aria-pressed={drawTool === 'pencil'} onClick={() => setDrawTool('pencil')}><Pencil size={14} />Pencil</button><button type="button" data-selected={drawTool === 'brush'} aria-pressed={drawTool === 'brush'} onClick={() => setDrawTool('brush')}><Brush size={14} />Brush</button><button type="button" data-selected={drawTool === 'marker'} aria-pressed={drawTool === 'marker'} onClick={() => setDrawTool('marker')}><Highlighter size={14} />Marker</button></div><div className="mc-draw-controls"><div className="mc-draw-colors" role="group" aria-label="Brush color">{['#f4c84e', '#173e32', '#ffffff', '#f08a86'].map(color => <button key={color} type="button" className="mc-color-swatch" style={{ background: color }} aria-label={`Brush color ${color}`} aria-pressed={drawColor === color} data-selected={drawColor === color} onClick={() => setDrawColor(color)} />)}</div><label className="mc-draw-width"><span>Size</span><input aria-label="Brush size" type="range" min="6" max="48" step="2" value={drawWidth} onChange={event => setDrawWidth(Number(event.target.value))} /></label></div></section>}
                {!preview && <div className="mc-background-studio"><div><strong>Canvas background</strong><span>Choose a calm starting point</span></div><div className="mc-background-options">{Object.entries(canvasBackgrounds).map(([key, item]) => <button key={key} type="button" aria-label={`${key} background`} aria-pressed={scene.background === key} data-selected={scene.background === key} onClick={() => commit({ ...sceneRef.current, background: key })}><span style={{ background: `linear-gradient(135deg,${item.first},${item.second})` }} />{key}</button>)}</div></div>}
                {!preview ? <div className="mc-caption-block"><strong>Optional caption</strong><span>Shown below the artwork in the feed.</span><div className="mc-caption-editor-wrap"><RichTextEditor editor={captionEditor} showFormatting /></div></div> : plainText(captionDoc).trim() ? <div className="mc-caption-preview"><RichPostView document={captionDoc} style={defaultRichStyle} /></div> : null}
            </section>
            {!preview && <aside id="community-layer-panel" className="mc-layer-panel"><div className="mc-layer-panel-heading"><div><strong>{selected?.type === 'text' ? 'Text tools' : 'Design tools'}</strong><span>{selected ? `Selected: ${selected.type}` : 'Select a canvas layer'}</span></div><div className="mc-layer-panel-actions">{selected && <button type="button" className="mc-icon-button" aria-label="Delete selected layer" onClick={() => deleteLayer(selected.id)}><Trash2 size={15} /></button>}<button type="button" className="mc-icon-button mc-mobile-panel-close" aria-label="Close editor tools" onClick={() => { setMobilePanel(null); setTextMenu(null); }}><X size={15} /></button></div></div>
                {selected && <div className="mc-layer-transform-controls" role="group" aria-label="Layer movement and transform controls"><div className="mc-layer-nudge-controls"><button type="button" aria-label="Move layer left" onClick={() => nudgeSelected(-12, 0)}>←</button><button type="button" aria-label="Move layer up" onClick={() => nudgeSelected(0, -12)}>↑</button><button type="button" aria-label="Move layer down" onClick={() => nudgeSelected(0, 12)}>↓</button><button type="button" aria-label="Move layer right" onClick={() => nudgeSelected(12, 0)}>→</button></div>{selected.type !== 'draw' && <><label className="mc-studio-control"><span>Layer size · {Math.round(selected.width)}px</span><input aria-label="Layer size" type="range" min="32" max={selected.type === 'sticker' ? 512 : 2160} step="4" value={Math.round(selected.width)} onChange={event => changeSelectedSize(Number(event.target.value))} /></label><label className="mc-studio-control"><span>Rotation · {Math.round(selected.rotation)}°</span><input aria-label="Layer rotation" type="range" min="-180" max="180" step="1" value={Math.max(-180, Math.min(180, Math.round(selected.rotation)))} onChange={event => changeSelectedRotation(Number(event.target.value))} /></label></>}</div>}
                {selected?.type === 'text' && <div className="mc-layer-controls"><label className="mc-studio-control"><span>Text</span><textarea maxLength={250} value={selected.text ?? ''} onChange={event => patchLayer(selected.id, { text: event.target.value })} /></label><label className="mc-studio-control"><span>Font</span><select value={selected.font ?? 'jakarta'} onChange={event => { const font = communityVisualFonts.find(item => item.id === event.target.value); if (font) void chooseVisualFont(font.id); }}>{communityVisualFonts.filter(font => !font.legacy || selected.font === font.id).map(font => <option key={font.id} value={font.id}>{font.name}</option>)}</select></label><label className="mc-studio-control"><span>Size · {selected.font_size ?? 36}px</span><input type="range" min="18" max="128" step="2" value={selected.font_size ?? 36} onChange={event => patchLayer(selected.id, { font_size: Number(event.target.value) })} /></label><div className="mc-layer-style-row"><label><input type="checkbox" checked={Boolean(selected.bold)} disabled={Math.max(...communityVisualFontsById[selected.font ?? 'jakarta'].weights) < 700} onChange={event => patchLayer(selected.id, { bold: event.target.checked })} /> Bold</label><label><input type="checkbox" checked={Boolean(selected.italic)} disabled={!communityVisualFontsById[selected.font ?? 'jakarta'].styles.includes('italic')} onChange={event => patchLayer(selected.id, { italic: event.target.checked })} /> Italic</label><select aria-label="Text alignment" value={selected.align ?? 'left'} onChange={event => patchLayer(selected.id, { align: event.target.value as CanvasLayer['align'] })}><option value="left">Left</option><option value="center">Center</option><option value="right">Right</option></select></div><div className="mc-layer-color-row"><span>Text color</span>{textColors.map(color => <button key={color} type="button" className="mc-color-swatch" style={{ background: color }} aria-label={`Text color ${color}`} aria-pressed={selected.color === color} data-selected={selected.color === color} onClick={() => patchLayer(selected.id, { color })} />)}</div><label className="mc-studio-control mc-custom-color-control"><span>Custom text color</span><input type="color" value={selected.color ?? '#173e32'} onChange={event => patchLayer(selected.id, { color: event.target.value })} /></label><label className="mc-studio-control"><span>Text background</span><select value={selected.background_color ?? ''} onChange={event => patchLayer(selected.id, { background_color: event.target.value || null })}><option value="">None</option><option value="#103f32">Forest</option><option value="#ffffff">White</option><option value="#e8bb45">Gold</option><option value="#172d39">Deep blue</option></select></label></div>}
                {selected?.type === 'sticker' && <div className="mc-layer-controls"><label className="mc-studio-control"><span>Opacity · {Math.round(selected.opacity * 100)}%</span><input type="range" min="10" max="100" value={Math.round(selected.opacity * 100)} onChange={event => patchLayer(selected.id, { opacity: Number(event.target.value) / 100 })} /></label></div>}
                {selected?.type === 'draw' && <div className="mc-layer-controls"><div className="mc-layer-color-row"><span>Stroke color</span>{['#173e32', '#ffffff', '#f4c84e', '#f08a86'].map(color => <button key={color} type="button" className="mc-color-swatch" style={{ background: color }} aria-label={`Stroke color ${color}`} aria-pressed={selected.stroke === color} data-selected={selected.stroke === color} onClick={() => patchLayer(selected.id, { stroke: color })} />)}</div><label className="mc-studio-control"><span>Stroke width · {selected.stroke_width ?? 18}px</span><input type="range" min="6" max="48" step="2" value={selected.stroke_width ?? 18} onChange={event => patchLayer(selected.id, { stroke_width: Number(event.target.value) })} /></label><label className="mc-studio-control"><span>Opacity · {Math.round(selected.opacity * 100)}%</span><input type="range" min="10" max="100" value={Math.round(selected.opacity * 100)} onChange={event => patchLayer(selected.id, { opacity: Number(event.target.value) / 100 })} /></label></div>}
                {selected && <div className="mc-layer-order"><button type="button" className="mc-button-secondary" onClick={() => reorder(selected.id, -1)}>Send backward</button><button type="button" className="mc-button-secondary" onClick={() => reorder(selected.id, 1)}>Bring forward</button></div>}
                <div className="mc-layer-list-heading"><strong>Layers</strong><span>{scene.layers.length}/12</span></div><div className="mc-layer-list">{scene.layers.slice().reverse().map((layer, index) => <div className="mc-layer-item" key={layer.id} data-selected={selectedId === layer.id}><button type="button" onClick={() => setSelectedId(layer.id)}><span>{layer.type === 'image' ? <ImagePlus size={14} /> : layer.type === 'sticker' ? layer.emoji : layer.type === 'draw' ? <Brush size={14} /> : <Pencil size={14} />}</span><span>{layer.type === 'text' ? (layer.text || 'Text layer').slice(0, 22) : layer.type === 'sticker' ? `${layer.emoji} Sticker` : layer.type === 'draw' ? 'Drawing' : 'Photo layer'}</span></button><span><button type="button" aria-label="Bring layer forward" disabled={index === 0} onClick={() => reorder(layer.id, 1)}>↑</button><button type="button" aria-label="Send layer backward" disabled={index === scene.layers.length - 1} onClick={() => reorder(layer.id, -1)}>↓</button></span></div>)}</div>
                {!feed.viewer.is_student && feed.shareable_resources.length > 0 && <label className="mc-studio-control mc-resource-control"><span>Approved wellness resource</span><select className="mc-select" value={resource} onChange={event => setResource(event.target.value)}><option value="">None</option>{feed.shareable_resources.map(item => <option key={item.id} value={item.id}>{item.title}</option>)}</select></label>}
            </aside>}
            {!preview && <nav className="mc-creative-mobile-nav" aria-label="Post editor tools">
                <button type="button" aria-label="Text" aria-expanded={mobilePanel === 'text'} data-selected={mobilePanel === 'text'} onClick={() => { setDrawing(false); setTextMenu(null); setMobilePanel(value => value === 'text' ? null : 'text'); }}><Heading2 size={19} /><span>Text</span></button>
                <button type="button" aria-label="Uploads" onClick={() => { setDrawing(false); setTextMenu(null); setMobilePanel(null); setPickerOpen(true); }}><ImagePlus size={19} /><span>Uploads</span></button>
                <Popover.Root open={mobileEmojiOpen} onOpenChange={setMobileEmojiOpen}><Popover.Trigger asChild><button type="button" aria-label="Elements and stickers"><Smile size={19} /><span>Elements</span></button></Popover.Trigger><Popover.Portal><Popover.Content className="mc-emoji-popover mc-emoji-mart-popover" side="top" align="center" sideOffset={8} collisionPadding={12}><EmojiMartPicker onPick={addSticker} /></Popover.Content></Popover.Portal></Popover.Root>
                <button type="button" aria-label="Draw" aria-expanded={mobilePanel === 'draw'} data-selected={mobilePanel === 'draw'} onClick={() => { const next = mobilePanel !== 'draw'; setDrawing(next); setTextMenu(null); setMobilePanel(next ? 'draw' : null); }}><Brush size={19} /><span>Draw</span></button>
                <button type="button" aria-label="Design and background" aria-expanded={mobilePanel === 'background'} data-selected={mobilePanel === 'background'} onClick={() => { setDrawing(false); setTextMenu(null); setMobilePanel(value => value === 'background' ? null : 'background'); }}><Sprout size={19} /><span>Design</span></button>
                <button type="button" aria-label="Caption" aria-expanded={mobilePanel === 'caption'} data-selected={mobilePanel === 'caption'} onClick={() => { setDrawing(false); setTextMenu(null); setMobilePanel(value => value === 'caption' ? null : 'caption'); }}><MessageCircle size={19} /><span>Caption</span></button>
                <button type="button" aria-label="Layers" aria-expanded={mobilePanel === 'layers'} aria-controls="community-layer-panel" data-selected={mobilePanel === 'layers'} onClick={() => { setDrawing(false); setTextMenu(null); setMobilePanel(value => value === 'layers' ? null : 'layers'); }}><Layers size={19} /><span>Layers</span></button>
            </nav>}
            {preview && <div className="mc-preview-caption-note">The caption appears below the finished canvas in the published post.</div>}
            <DashboardModal uppy={uppy} open={pickerOpen} onRequestClose={() => setPickerOpen(false)} proudlyDisplayPoweredByUppy={false} hideUploadButton note="JPEG, PNG, or WebP · up to 5 MB. Upload happens with the post." />
        </div>
        </div>
    </Dialog.Content></Dialog.Portal></Dialog.Root>;
}
function RichPostStudioLegacyDialog({ feed, open, onOpenChange, editing, onPublished, onToast }: { feed: Feed; open: boolean; onOpenChange: (open: boolean) => void; editing: Post | null; onPublished: () => void; onToast: (message: string) => void }) {
    const initialMode = editing?.post_format === 'visual' ? 'visual' : 'rich';
    const [mode, setMode] = useState<'rich' | 'visual'>(initialMode);
    const [category, setCategory] = useState(editing?.category ?? 'general');
    const [anonymous, setAnonymous] = useState(false);
    const [support, setSupport] = useState(editing?.support_label ?? '');
    const [resource, setResource] = useState('');
    const [style, setStyle] = useState<PostStyle>(editing?.post_style ?? defaultRichStyle);
    const [visualTheme, setVisualTheme] = useState('mint');
    const [draft, setDraft] = useState(editing?.message ?? '');
    const [richDocument, setRichDocument] = useState<RichNode>(() => richDocumentFor(editing));
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const editor = useEditor({
        extensions: [
            StarterKit.configure({ heading: { levels: [2, 3] } }),
            TextStyleKit.configure({ backgroundColor: false, lineHeight: false }),
            TextAlign.configure({ types: ['paragraph', 'heading'], alignments: ['left', 'center', 'right'], defaultAlignment: 'left' }),
        ],
        content: richDocumentFor(editing),
        onUpdate: ({ editor: currentEditor }) => {
            setDraft(currentEditor.getText({ blockSeparator: '\n' }));
            setRichDocument(currentEditor.getJSON() as RichNode);
        },
        editorProps: { attributes: { id: 'community-post-editor', class: 'mc-editor-content', 'aria-label': 'Write your community post' } },
    });
    const uppy = useMemo(() => new Uppy<Record<string, unknown>, Record<string, unknown>>({ restrictions: { maxNumberOfFiles: 1, maxFileSize: 5 * 1024 * 1024, allowedFileTypes: ['image/jpeg', 'image/png', 'image/webp'] }, autoProceed: false }), []);
    const [selectedFile, setSelectedFile] = useState<File | null>(null);
    const [selectedImageUrl, setSelectedImageUrl] = useState<string | null>(null);
    useEffect(() => { const sync = () => setSelectedFile((uppy.getFiles()[0]?.data as File | undefined) ?? null); uppy.on('file-added', sync); uppy.on('file-removed', sync); return () => { uppy.off('file-added', sync); uppy.off('file-removed', sync); uppy.destroy(); }; }, [uppy]);
    useEffect(() => { if (!selectedFile) { setSelectedImageUrl(null); return; } const url = URL.createObjectURL(selectedFile); setSelectedImageUrl(url); return () => URL.revokeObjectURL(url); }, [selectedFile]);
    useEffect(() => { if (!open) { uppy.cancelAll(); setSelectedFile(null); return; } setMode(editing?.post_format === 'visual' ? 'visual' : 'rich'); setCategory(editing?.category ?? 'general'); setSupport(editing?.support_label ?? ''); setResource(''); setAnonymous(false); setStyle(editing?.post_style ?? defaultRichStyle); setError(null); setDraft(editing?.message ?? ''); setRichDocument(richDocumentFor(editing)); editor?.commands.setContent(richDocumentFor(editing)); }, [open, editing, editor, uppy]);
    const insertEmoji = useCallback((emoji: string) => editor?.chain().focus().insertContent(emoji).run(), [editor]);
    const publish = async () => {
        const document = (editor?.getJSON() as RichNode | undefined) ?? richDocumentFor(editing);
        const text = plainText(document).trim();
        if (text.length < 5) { setError('Write at least five characters before publishing.'); return; }
        setBusy(true); setError(null);
        try {
            const body = new FormData(); body.set('category', category); if (support) body.set('support_label', support);
            if (mode === 'visual') { body.set('post_format', 'visual'); body.set('visual_text', text.slice(0, 500)); body.set('visual_layout', JSON.stringify({ background: visualTheme, font_size: 48, color: visualTheme === 'forest' || visualTheme === 'night' ? '#ffffff' : '#153f32', align: 'center', x: 50, y: 50 })); }
            else { body.set('post_format', 'rich'); body.set('rich_content', JSON.stringify(document)); body.set('post_style', JSON.stringify(style)); if (resource && !editing) body.set('resource_id', resource); }
            if (feed.viewer.is_student && anonymous && !editing) body.set('is_anonymous', '1'); if (selectedFile) body.set('image', selectedFile);
            const url = editing ? `${feed.urls.image_base}/${editing.id}` : feed.urls.post; if (editing) body.set('_method', 'PUT');
            const result = await requestJson<{ message?: string; is_approved?: boolean }>(url, { method: 'POST', body }); onOpenChange(false); onPublished(); onToast(result.message ?? (result.is_approved === false ? 'A private safety check is needed for this post.' : 'Your post is now live in Community Circle.'));
        } catch (caught) { setError(caught instanceof Error ? caught.message : 'Unable to publish this post.'); } finally { setBusy(false); }
    };
    const document = (editor?.getJSON() as RichNode | undefined) ?? richDocument;
    return <Dialog.Root open={open} onOpenChange={onOpenChange}><Dialog.Portal><Dialog.Overlay className="mc-dialog-overlay" /><Dialog.Content className="mc-dialog" aria-describedby="post-studio-description">
        <div className="mc-dialog-header"><div><div className="mc-eyebrow">{editing ? 'Edit your post' : 'Community Circle'}</div><Dialog.Title>{editing ? 'Update your post' : 'Share with the Circle'}</Dialog.Title><Dialog.Description id="post-studio-description">Write, style, and share a thoughtful post. Photos are supported; video sharing isn’t available yet.</Dialog.Description></div><Dialog.Close asChild><button className="mc-icon-button" aria-label="Close post studio"><X size={18} /></button></Dialog.Close></div>
        <div className="mc-dialog-body">{error && <div className="mc-error" role="alert">{error}</div>}<div className="mc-studio-topline"><label className="mc-field mc-topic-field"><span>Topic</span><select className="mc-select" value={category} onChange={event => setCategory(event.target.value)}>{feed.categories.map(item => <option value={item.key} key={item.key}>{item.label}</option>)}</select></label><div className="mc-studio-mode" role="group" aria-label="Post type"><button type="button" disabled={Boolean(editing)} className={mode === 'rich' ? 'mc-button' : 'mc-button-secondary'} onClick={() => setMode('rich')}>Post</button><button type="button" disabled={Boolean(editing)} className={mode === 'visual' ? 'mc-button' : 'mc-button-secondary'} onClick={() => setMode('visual')}>Visual</button></div></div>
            <div className="mc-studio-main">
                <div className="mc-field"><label htmlFor="community-post-editor">Your message</label><RichTextEditor editor={editor} showFormatting={mode === 'rich'} /></div>
                {mode === 'rich' ? <div className="mc-studio-tools"><FontStudio style={style} onChange={setStyle} editor={editor} /></div> : <div className="mc-field"><label>Visual post preview</label><BackgroundStudio theme={visualTheme} onTheme={setVisualTheme} text={draft.trim()} font="Georgia, serif" /></div>}
                <div className="mc-emoji-row"><Popover.Root><Popover.Trigger asChild><button type="button" className="mc-icon-button" aria-label="Open searchable emoji picker" title="Add emoji" onMouseDown={event => event.preventDefault()}><Smile size={16} /></button></Popover.Trigger><Popover.Portal><Popover.Content className="mc-emoji-popover" side="bottom" align="start" sideOffset={8} collisionPadding={12} avoidCollisions><EmojiMartPicker onPick={insertEmoji} /></Popover.Content></Popover.Portal></Popover.Root><span>Add emoji</span></div>
                {mode === 'rich' && <details className="mc-live-preview"><summary>Preview and background</summary><RichBackgroundStudio style={style} onChange={setStyle} document={richDocument} imageUrl={selectedImageUrl ?? editing?.image_url ?? null} /></details>}
                <div className="mc-studio-options"><div className="mc-field mc-media-field"><label>Photo attachment</label><MediaUploader uppy={uppy} /><MediaPreview file={selectedFile} /><span className="mc-upload-note">Choose one photo, up to 5 MB.</span></div>{mode === 'rich' && !editing && !feed.viewer.is_student && feed.shareable_resources.length > 0 && <div className="mc-field"><label>Approved wellness resource (optional)</label><select className="mc-select" value={resource} onChange={event => setResource(event.target.value)}><option value="">No resource attached</option>{feed.shareable_resources.map(item => <option key={item.id} value={item.id}>{item.title}</option>)}</select></div>}<label className="mc-field mc-support-field"><span>Support label <small>(optional)</small></span><select className="mc-select" value={support} onChange={event => setSupport(event.target.value)}><option value="">None</option><option value="advice">Looking for advice</option><option value="encouragement">Need encouragement</option><option value="sharing">Just sharing</option><option value="listen">Someone to listen</option></select></label>{feed.viewer.is_student && !editing && <PostAudienceSelector checked={anonymous} onChange={setAnonymous} />}</div>
            </div></div>
        <PublishControls busy={busy} editing={Boolean(editing)} isStudent={feed.viewer.is_student} onCancel={() => onOpenChange(false)} onPublish={publish} />
    </Dialog.Content></Dialog.Portal></Dialog.Root>;
}

function PostStudioDialog({ feed, open, onOpenChange, editing, onPublished, onToast }: { feed: Feed; open: boolean; onOpenChange: (open: boolean) => void; editing: Post | null; onPublished: () => void; onToast: (message: string) => void }) {
    const [visualOpen, setVisualOpen] = useState(false);
    const [visualScene, setVisualScene] = useState<VisualComposition | null>(null);
    const [visualFile, setVisualFile] = useState<File | null>(null);
    const [visualSourceFile, setVisualSourceFile] = useState<File | null>(null);
    const [visualSourceText, setVisualSourceText] = useState('');
    const [category, setCategory] = useState(editing?.category ?? 'general');
    const [support, setSupport] = useState(editing?.support_label ?? '');
    const [resource, setResource] = useState(String(editing?.resource?.id ?? ''));
    const [anonymous, setAnonymous] = useState(false);
    const [style, setStyle] = useState<PostStyle>(editing?.post_style ?? defaultRichStyle);
    const [selectedFile, setSelectedFile] = useState<File | null>(null);
    const [photoUrl, setPhotoUrl] = useState<string | null>(null);
    const [pickerOpen, setPickerOpen] = useState(false);
    const photoInputRef = useRef<HTMLInputElement>(null);
    const [stylesOpen, setStylesOpen] = useState(false);
    const [formatOpen, setFormatOpen] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);
    const busyRef = useRef(false);
    const sessionRef = useRef(false);
    const textBeforeVisual = useRef<RichNode | null>(null);
    const uppy = useMemo(() => new Uppy<Record<string, unknown>, Record<string, unknown>>({ restrictions: { maxNumberOfFiles: 1, maxFileSize: 5 * 1024 * 1024, allowedFileTypes: ['image/jpeg', 'image/png', 'image/webp'] }, autoProceed: false }), []);
    const editor = useEditor({
        extensions: [StarterKit.configure({ heading: { levels: [2, 3] } }), TextStyleKit.configure({ backgroundColor: false, lineHeight: false }), TextAlign.configure({ types: ['paragraph', 'heading'], alignments: ['left', 'center', 'right'], defaultAlignment: 'left' })],
        content: richDocumentFor(editing),
        editorProps: { attributes: { id: 'community-post-editor', class: 'mc-editor-content', 'aria-label': 'Write your community post' } },
    });
    const [draft, setDraft] = useState(editing?.message ?? '');
    useEffect(() => {
        if (!editor) return;
        const update = () => setDraft(editor.getText({ blockSeparator: '\n' }));
        editor.on('update', update);
        return () => { editor.off('update', update); };
    }, [editor]);
    useEffect(() => {
        const sync = () => setSelectedFile((uppy.getFiles()[0]?.data as File | undefined) ?? null);
        uppy.on('file-added', sync); uppy.on('file-removed', sync);
        return () => { uppy.off('file-added', sync); uppy.off('file-removed', sync); uppy.destroy(); };
    }, [uppy]);
    useEffect(() => {
        const file = visualScene ? visualFile : selectedFile;
        if (!file) { setPhotoUrl(null); return; }
        const url = URL.createObjectURL(file); setPhotoUrl(url);
        return () => URL.revokeObjectURL(url);
    }, [selectedFile, visualFile, visualScene]);
    useEffect(() => {
        if (!open) { sessionRef.current = false; textBeforeVisual.current = null; setVisualOpen(false); setVisualScene(null); setVisualFile(null); uppy.getFiles().forEach(file => uppy.removeFile(file.id)); return; }
        if (sessionRef.current) return;
        sessionRef.current = true;
        setCategory(editing?.category ?? 'general'); setSupport(editing?.support_label ?? ''); setResource(String(editing?.resource?.id ?? '')); setAnonymous(false); setStyle(editing?.post_style ?? defaultRichStyle); setError(null); setStylesOpen(false); setFormatOpen(false);
        editor?.commands.setContent(richDocumentFor(editing)); setDraft(editing?.message ?? '');
    }, [open, editing, editor, uppy]);
    useEffect(() => {
        if (!open) return;
        const visualViewport = window.visualViewport;
        const updateViewportHeight = () => {
            if (window.matchMedia('(max-width: 650px)').matches && visualViewport) {
                document.documentElement.style.setProperty('--mc-community-composer-vh', `${visualViewport.height}px`);
            } else {
                document.documentElement.style.removeProperty('--mc-community-composer-vh');
            }
        };
        updateViewportHeight();
        window.addEventListener('resize', updateViewportHeight);
        visualViewport?.addEventListener('resize', updateViewportHeight);
        visualViewport?.addEventListener('scroll', updateViewportHeight);
        return () => {
            window.removeEventListener('resize', updateViewportHeight);
            visualViewport?.removeEventListener('resize', updateViewportHeight);
            visualViewport?.removeEventListener('scroll', updateViewportHeight);
            document.documentElement.style.removeProperty('--mc-community-composer-vh');
        };
    }, [open]);
    const close = () => {
        if (busyRef.current) return;
        if ((draft.trim() || selectedFile || visualScene) && !window.confirm('Discard this post draft?')) return;
        onOpenChange(false);
    };
    const openVisual = () => {
        if (!visualScene && !selectedFile && draft.trim()) textBeforeVisual.current = (editor?.getJSON() as RichNode | undefined) ?? null;
        setVisualSourceFile(visualScene ? visualFile : selectedFile);
        setVisualSourceText(visualScene ? '' : draft.trim());
        setVisualOpen(true);
    };
    const publish = async () => {
        if (busyRef.current) return;
        const document = (editor?.getJSON() as RichNode | undefined) ?? richDocumentFor(editing);
        const text = plainText(document).trim();
        if (!visualScene && text.length < 5 && (editing || !selectedFile)) { setError('Write at least five characters or attach a photo before publishing.'); return; }
        if (visualScene && visualScene.layers.length === 0) { setError('Add content to the visual before publishing.'); return; }
        busyRef.current = true; setBusy(true); setError(null);
        try {
            const body = new FormData(); body.set('category', category);
            if (support) body.set('support_label', support);
            if (anonymous && feed.viewer.is_student && !editing) body.set('is_anonymous', '1');
            if (visualScene && !editing) {
                body.set('post_format', 'visual');
                body.set('visual_layout', JSON.stringify(visualScene));
                body.set('visual_text', visualScene.layers.filter(layer => layer.type === 'text').map(layer => layer.text ?? '').join('\n').slice(0, 2000));
                if (text && text !== visualScene.layers.filter(layer => layer.type === 'text').map(layer => layer.text ?? '').join('\n').trim()) body.set('visual_caption', JSON.stringify(document));
                if (visualFile) body.set('image', visualFile);
            } else if (!editing && selectedFile && text.length < 5) {
                body.set('post_format', 'text'); body.set('message', text); body.set('image', selectedFile);
                if (resource) body.set('resource_id', resource);
            } else {
                body.set('post_format', 'rich'); body.set('rich_content', JSON.stringify(document)); body.set('post_style', JSON.stringify(style));
                if (resource && !editing) body.set('resource_id', resource);
                if (selectedFile) body.set('image', selectedFile);
            }
            if (editing) body.set('_method', 'PUT');
            const result = await requestJson<{ message?: string; is_approved?: boolean }>(editing ? `${feed.urls.image_base}/${editing.id}` : feed.urls.post, { method: 'POST', body });
            onOpenChange(false); onPublished(); onToast(result.message ?? (result.is_approved === false ? 'Your post is awaiting a private safety review.' : 'Your post is now live in Community Circle.'));
        } catch (caught) { setError(caught instanceof Error ? caught.message : 'Unable to publish this post.'); }
        finally { busyRef.current = false; setBusy(false); }
    };
    const canPublish = Boolean(visualScene) || (!editing && Boolean(selectedFile)) || draft.trim().length >= 5;
    const choosePhoto = () => {
        if (window.matchMedia('(max-width: 650px)').matches) {
            photoInputRef.current?.click();
            return;
        }
        setPickerOpen(true);
    };
    const addPhoto = (event: React.ChangeEvent<HTMLInputElement>) => {
        const file = event.currentTarget.files?.[0];
        event.currentTarget.value = '';
        if (!file) return;
        try {
            uppy.addFile({ name: file.name, type: file.type, data: file });
            setError(null);
        } catch (caught) {
            const reason = caught instanceof Error ? caught.message : 'Unable to add this photo.';
            setError(`${reason} Choose a JPEG, PNG, or WebP image up to 5 MB.`);
        }
    };
    if (editing?.post_format === 'visual') return <VisualPostStudioDialog feed={feed} open={open} onOpenChange={onOpenChange} editing={editing} onPublished={onPublished} onToast={onToast} />;
    return <>
        <Dialog.Root open={open && !visualOpen} onOpenChange={value => { if (!value) close(); }}><Dialog.Portal><Dialog.Overlay className="mc-dialog-overlay" /><Dialog.Content className="mc-dialog mc-composer-dialog" aria-describedby="community-composer-help">
            <header className="mc-composer-header"><button type="button" className="mc-composer-close" aria-label="Close create post" onClick={close}><X size={20} /></button><div><span className="mc-composer-kicker">Community Circle</span><Dialog.Title>{editing ? 'Edit post' : 'Create post'}</Dialog.Title></div><button type="button" className="mc-button mc-composer-top-publish" disabled={busy || !canPublish} onClick={() => void publish()}>{busy ? 'Posting…' : editing ? 'Save' : 'Post'}</button></header>
            <Dialog.Description id="community-composer-help" className="mc-sr-only">Write a post, optionally add a background or photo, then publish. A visual editor is available only when you choose it.</Dialog.Description>
            <input ref={photoInputRef} className="mc-photo-input" type="file" accept="image/jpeg,image/png,image/webp" tabIndex={-1} onChange={addPhoto} />
            <div className="mc-composer-body">{error && <div role="alert" className="mc-error">{error}</div>}
                <div className="mc-composer-author"><span className="mc-composer-avatar" aria-hidden="true">{feed.viewer.name.slice(0, 1).toUpperCase()}</span><div><strong>{feed.viewer.name}</strong><span>{feed.viewer.role_label ?? 'Community member'}</span></div></div>
                <div className="mc-composer-meta"><label><span className="mc-composer-field-label">Topic</span><select className="mc-select" value={category} onChange={event => setCategory(event.target.value)}>{feed.categories.map(item => <option key={item.key} value={item.key}>{item.label}</option>)}</select></label><label><span className="mc-composer-field-label">Support label <span className="mc-composer-optional">(optional)</span></span><select className="mc-select" value={support} onChange={event => setSupport(event.target.value)}><option value="">None</option><option value="advice">Looking for advice</option><option value="encouragement">Need encouragement</option><option value="sharing">Just sharing</option><option value="listen">Someone to listen</option></select></label></div>
                {feed.viewer.is_student && !editing && <PostAudienceSelector checked={anonymous} onChange={setAnonymous} />}
                <div className="mc-composer-writing" data-background={style.background} data-font={style.font} data-size={style.size}><EditorContent editor={editor} />{!draft.trim() && <span className="mc-composer-placeholder" aria-hidden="true">What's on your mind?</span>}</div>
                {visualScene && <div className="mc-composer-visual-preview"><CompositionCanvas layout={visualScene} imageUrl={photoUrl} /><div><span>Visual ready to share</span><button type="button" onClick={openVisual}><Pencil size={16} /> Edit visual</button><button type="button" onClick={() => { if (textBeforeVisual.current) editor?.commands.setContent(textBeforeVisual.current); textBeforeVisual.current = null; setVisualScene(null); setVisualFile(null); }}>Remove visual</button></div></div>}
                {!visualScene && (photoUrl || editing?.image_url) && <div className="mc-composer-photo"><img src={photoUrl ?? editing?.image_url ?? ''} alt="Photo attachment preview" /><div><button type="button" onClick={openVisual}><Pencil size={16} /> Edit photo</button>{selectedFile && <button type="button" onClick={() => uppy.getFiles().forEach(file => uppy.removeFile(file.id))}><Trash2 size={16} /> Remove</button>}</div></div>}
                {stylesOpen && <section className="mc-composer-styles" aria-label="Post background styles"><div><strong>Background</strong><button type="button" aria-label="Close background styles" onClick={() => setStylesOpen(false)}><X size={17} /></button></div><div className="mc-composer-style-list" role="group" aria-label="Choose a background">{postStyles.map(item => <button key={item.background} type="button" data-background={item.background} data-selected={style.background === item.background} aria-pressed={style.background === item.background} aria-label={`${item.background.replaceAll('-', ' ')} background`} onClick={() => setStyle(current => ({ ...current, background: item.background }))}><span>Aa</span></button>)}</div></section>}
                {formatOpen && <div className="mc-composer-format"><FormattingToolbar editor={editor} /><FontStudio style={style} onChange={setStyle} editor={editor} /></div>}
                <div className="mc-composer-add"><span>Add to your post</span><div><button type="button" aria-label="Add photo" title="Add photo" onClick={choosePhoto}><ImagePlus size={22} /><span>Photo</span></button><button type="button" aria-label="Choose background" title="Choose background" aria-expanded={stylesOpen} onClick={() => setStylesOpen(value => !value)}><Brush size={22} /><span>Background</span></button><Popover.Root><Popover.Trigger asChild><button type="button" aria-label="Add emoji" title="Add emoji"><Smile size={22} /><span>Emoji</span></button></Popover.Trigger><Popover.Portal><Popover.Content className="mc-emoji-popover" side="top" collisionPadding={12}><EmojiMartPicker onPick={emoji => editor?.chain().focus().insertContent(emoji).run()} /></Popover.Content></Popover.Portal></Popover.Root><button type="button" aria-label="Text formatting" aria-expanded={formatOpen} onClick={() => setFormatOpen(value => !value)}><Bold size={22} /><span>Text</span></button><button type="button" aria-label="Open visual editor" onClick={openVisual}><Layers size={22} /><span>Visual editor</span></button></div></div>
                {!editing && !feed.viewer.is_student && feed.shareable_resources.length > 0 && <label className="mc-composer-resource">Approved wellness resource <select className="mc-select" value={resource} onChange={event => setResource(event.target.value)}><option value="">None</option>{feed.shareable_resources.map(item => <option key={item.id} value={item.id}>{item.title}</option>)}</select></label>}
            </div>
            <footer className="mc-composer-footer"><button type="button" className="mc-button-secondary" onClick={close}>Cancel</button><button type="button" className="mc-button" disabled={busy || !canPublish} onClick={() => void publish()}>{busy ? 'Posting…' : editing ? 'Save changes' : 'Publish post'}</button></footer>
            <DashboardModal uppy={uppy} open={pickerOpen} onRequestClose={() => setPickerOpen(false)} proudlyDisplayPoweredByUppy={false} hideUploadButton note="JPEG, PNG, or WebP · up to 5 MB. Upload happens when you publish." />
        </Dialog.Content></Dialog.Portal></Dialog.Root>
        {visualOpen && <VisualPostStudioDialog feed={feed} open={visualOpen} onOpenChange={setVisualOpen} editing={null} onPublished={onPublished} onToast={onToast} initialFile={visualSourceFile} initialText={visualSourceText} initialScene={visualScene} onApply={(scene, file, caption) => { setVisualScene(scene); setVisualFile(file); if (visualSourceFile && !file) uppy.getFiles().forEach(item => uppy.removeFile(item.id)); if (plainText(caption).trim()) editor?.commands.setContent(caption); else if (textBeforeVisual.current) editor?.commands.setContent(emptyCaption()); setVisualOpen(false); }} />}
    </>;
}

function CommunityPage({ initialUrl }: { initialUrl: string }) {
    const [feed, setFeed] = useState<Feed | null>(null); const [loading, setLoading] = useState(true); const [error, setError] = useState<string | null>(null); const [studio, setStudio] = useState(false); const [editing, setEditing] = useState<Post | null>(null); const [toast, setToast] = useState<string | null>(null); const latestUrl = useRef(initialUrl);
    const activeRequest = useRef<AbortController | null>(null);
    const queryRef = useRef<Query | null>(null);
    const failedQuery = useRef<Query | null>(null);
    const feedRef = useRef<Feed | null>(null);
    const load = async (next?: Partial<Query>) => {
        activeRequest.current?.abort();
        const controller = new AbortController();
        activeRequest.current = controller;
        const current = feedRef.current;
        const query = current && next ? { ...(queryRef.current ?? current.filters), ...next } : queryRef.current;
        const url = current && query ? buildFeedUrl(current.urls.feed, query) : latestUrl.current;
        if (query) queryRef.current = query;
        setLoading(true);
        setError(null);
        try {
            const result = await requestJson<Feed>(url, { signal: controller.signal });
            if (controller.signal.aborted) return;
            latestUrl.current = url;
            const requested = new URL(url, window.location.origin).searchParams;
            queryRef.current = {
                ...result.filters,
                ...(requested.has('page') ? { page: Number(requested.get('page')) } : {}),
                ...(requested.has('my_page') ? { my_page: Number(requested.get('my_page')) } : {}),
            };
            failedQuery.current = null;
            feedRef.current = result;
            setFeed(result);
            document.documentElement.classList.remove('community-react-loading');
            document.body.classList.add('community-react-ready');
        } catch (caught) {
            if (controller.signal.aborted) return;
            failedQuery.current = query;
            queryRef.current = query ?? feedRef.current?.filters ?? null;
            if (!feedRef.current) document.documentElement.classList.remove('community-react-loading');
            setError(caught instanceof Error ? caught.message : 'Could not load the Community feed. Please try again.');
        } finally {
            if (!controller.signal.aborted) setLoading(false);
        }
    };
    useEffect(() => { void load(); return () => { activeRequest.current?.abort(); document.body.classList.remove('community-react-ready'); document.documentElement.classList.remove('community-react-loading'); }; }, []);
    useEffect(() => { if (!toast) return; const timeout = window.setTimeout(() => setToast(null), 4500); return () => window.clearTimeout(timeout); }, [toast]);
    if (loading && !feed) return <div className="mc-react"><div className="mc-card mc-loading"><LoaderCircle className="spin" size={24} /> Loading Community Circle…</div></div>;
    if (!feed) return null;
    const openStudio = () => { setEditing(null); setStudio(true); };
    const activeTab: CommunityTab = feed.filters.view === 'mine' ? 'mine' : feed.viewer.can_moderate && (feed.filters.moderation ?? 'published') !== 'published' ? 'moderation' : 'feed';
    const selectTab = (tab: CommunityTab) => {
        if (tab === 'mine') void load({ view: 'mine', status: 'all', page: 1, my_page: 1 });
        else if (tab === 'moderation') void load({ view: 'feed', moderation: 'all', page: 1, my_page: 1 });
        else void load({ view: 'feed', moderation: feed.viewer.can_moderate ? 'published' : 'all', page: 1, my_page: 1 });
    };
    const resetFilteredPage = (next: Partial<Query>) => void load({ ...next, page: 1, my_page: 1 });
    const page = activeTab === 'mine' ? feed.my_pagination : feed.pagination;
    const currentPage = activeTab === 'mine' ? feed.my_pagination.current_page : feed.pagination.current_page;
    const goToPage = (nextPage: number) => void load(activeTab === 'mine' ? { my_page: nextPage, page: 1 } : { page: nextPage, my_page: 1 });
    return <div className="mc-react"><div className="mc-shell"><section className="mc-main" aria-labelledby="community-heading">
        <CommunityHeader feed={feed} onCompose={openStudio} />
        <CommunityTabs feed={feed} active={activeTab} onSelect={selectTab} />
        {!feed.viewer.can_interact && <div className="mc-notice"><Lock size={14} aria-hidden="true" /> Your current privacy consent allows reading moderated discussions but not posting or reacting.</div>}
        <section id="community-tab-panel" className="mc-tab-panel" role="tabpanel" aria-labelledby={`community-tab-${activeTab}`} tabIndex={0}>
            {activeTab !== 'mine' && <CommunityFilters feed={feed} onQuery={resetFilteredPage} />}
            {activeTab === 'mine' && <MyPostFilters status={feed.filters.status} onChange={status => void load({ view: 'mine', status, page: 1, my_page: 1 })} />}
            {activeTab === 'moderation' && <AdminFeedControls feed={feed} onModeration={moderation => void load({ moderation, view: 'feed', page: 1, my_page: 1 })} />}
            {error && <div className="mc-feed-error" role="alert"><span>{error}</span><button type="button" onClick={() => void load(failedQuery.current ?? undefined)}>Try again</button></div>}
            <div className="mc-feed-status" role="status" aria-live="polite">{loading ? 'Refreshing community posts…' : ''}</div>
            <CommunityFeed feed={feed} tab={activeTab} onReload={() => void load()} onCompose={openStudio} onEdit={post => { setEditing(post); setStudio(true); }} onToast={setToast} />
            <CommunityPagination currentPage={currentPage} lastPage={page.last_page} total={page.total} perPage={activeTab === 'mine' ? 10 : 15} onPage={goToPage} />
        </section>
        <CommunityGuidance feed={feed} />
    </section></div><PostStudioDialog feed={feed} open={studio} onOpenChange={setStudio} editing={editing} onPublished={() => void load({ view: editing ? 'mine' : 'feed', page: 1, my_page: 1 })} onToast={setToast} />{toast && <div className="mc-toast" role="status">{toast}</div>}</div>;
}

const mount = document.getElementById('community-react-root');
if (mount) createRoot(mount).render(<CommunityPage initialUrl={mount.dataset.feedUrl || '/student/community/data'} />);

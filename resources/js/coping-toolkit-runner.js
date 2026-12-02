export const BREATHING_PHASES = Object.freeze([
    { label: 'Gentle inhale', seconds: 4, kind: 'inhale' },
    { label: 'Optional hold', seconds: 4, kind: 'hold' },
    { label: 'Gentle exhale', seconds: 4, kind: 'exhale' },
    { label: 'Optional rest', seconds: 4, kind: 'rest' },
]);

export const PRACTICE_TUTORIALS = Object.freeze({
    'ucla-diaphragmatic-breathing': Object.freeze({
        videoId: 'g2wo2Impnfg',
        title: 'Diaphragmatic Breathing | UCLA Integrative Digestive Health and Wellness Program',
        source: 'UCLA Health',
    }),
    'ucla-breathing-meditation': Object.freeze({
        videoId: 'YFSc7Ck0Ao0',
        title: 'Breathing Meditation | UCLA Mindful Awareness Research Center',
        source: 'UCLA Health',
    }),
});

const DEMONSTRATION_ROOT = '/assets/coping/demonstrations';
const SPRITE_SOURCE_FRAME_RATE = 15;
const spriteState = (startFrame, endFrame, playbackMode, restingPose, transition = 'hold') => Object.freeze({
    startFrame,
    endFrame,
    sourceFrameRate: SPRITE_SOURCE_FRAME_RATE,
    playbackMode,
    loop: playbackMode === 'loop',
    transition,
    restingPose,
});
const staticSpriteState = (frame) => spriteState(frame, frame, 'static', frame);
const stagedSpriteState = (startFrame, endFrame, restingPose = endFrame) => spriteState(
    startFrame,
    endFrame,
    'once',
    restingPose,
    'restart-on-stage-change',
);
const loopingSpriteState = (startFrame, endFrame, restingPose = endFrame) => spriteState(
    startFrame,
    endFrame,
    'loop',
    restingPose,
    'loop-in-current-stage',
);

const createPracticeMedia = (id, label, note, states) => Object.freeze({
    id,
    label,
    note,
    poster: `${DEMONSTRATION_ROOT}/previews/MAGIREM-${id}-spritesheet-60f-frame-01.png`,
    sprite: `${DEMONSTRATION_ROOT}/sprites/MAGIREM-${id}-spritesheet-60f.png`,
    video: `${DEMONSTRATION_ROOT}/videos/MAGIREM-${id}-loop-h264.mp4`,
    columns: 8,
    cellSize: 256,
    frameCount: 60,
    durationMs: 4000,
    animation: Object.freeze({
        sourceFrameRate: SPRITE_SOURCE_FRAME_RATE,
        states: Object.freeze(states),
    }),
});

const BOX_BREATHING_MEDIA = createPracticeMedia(
    'box-breathing',
    'Box breathing',
    'Four supplied 15-frame segments follow the existing comfortable breathing phases. The animation never changes or requires the activity pace.',
    {
        inhale: stagedSpriteState(1, 15, 15),
        hold: stagedSpriteState(16, 30, 30),
        exhale: stagedSpriteState(31, 45, 45),
        rest: stagedSpriteState(46, 60, 60),
    },
);
const MUSCLE_RELAXATION_MEDIA = createPracticeMedia(
    'progressive-muscle-relaxation',
    'Progressive muscle relaxation',
    'Only the hands and forearms have a matching tension-and-release sequence. Other muscle groups use a still pose; follow the written cue.',
    {
        'muscle-hands-ready': staticSpriteState(1),
        'muscle-hands-tense': stagedSpriteState(17, 40, 40),
        'muscle-hands-release': stagedSpriteState(41, 60, 60),
        'muscle-other-rest': staticSpriteState(60),
    },
);
const COGNITIVE_REFRAMING_MEDIA = createPracticeMedia(
    'cognitive-reframing',
    'Cognitive reframing',
    'The callout shifts from a crossed-out thought toward a check mark. It is illustrative, not a judgment of your thought.',
    {
        'reframe-thought': stagedSpriteState(1, 16, 16),
        'reframe-alternative': stagedSpriteState(17, 40, 40),
    },
);
const GROUNDING_MEDIA = createPracticeMedia(
    'grounding-technique',
    'Grounding technique',
    'The supplied scene highlights sensory symbols in sequence. Use the current step, not the animation, as your guide.',
    {
        'grounding-feel': stagedSpriteState(1, 8, 8),
        'grounding-see': stagedSpriteState(9, 20, 20),
        'grounding-hear': stagedSpriteState(21, 40, 40),
        'grounding-smell': stagedSpriteState(41, 52, 52),
        'grounding-taste': stagedSpriteState(53, 60, 60),
    },
);
const JOURNALING_MEDIA = createPracticeMedia(
    'journaling',
    'Journaling',
    'Still writing illustration. It does not move while you write.',
    { writing: staticSpriteState(1) },
);
const PHYSICAL_ACTIVITY_MEDIA = createPracticeMedia(
    'physical-activity',
    'Comfortable movement',
    'One optional walking example. Choose a comfortable seated or standing alternative; there is no required pace or distance.',
    { walking: loopingSpriteState(1, 60, 60) },
);

export const PRACTICE_MEDIA = Object.freeze({
    'box breathing': BOX_BREATHING_MEDIA,
    'progressive muscle relaxation': MUSCLE_RELAXATION_MEDIA,
    'cognitive reframing': COGNITIVE_REFRAMING_MEDIA,
    'grounding technique 5 4 3 2 1': GROUNDING_MEDIA,
    '5 4 3 2 1 grounding': GROUNDING_MEDIA,
    journaling: JOURNALING_MEDIA,
    'expressive journaling': JOURNALING_MEDIA,
    'physical activity': PHYSICAL_ACTIVITY_MEDIA,
    'take a walk': PHYSICAL_ACTIVITY_MEDIA,
});

export const PRACTICE_GUIDANCE = Object.freeze({
    '4 7 8 breathing': Object.freeze({ label: 'Paced breathing', title: 'Let the breath stay gentle', caption: 'Optional holds can be skipped. Breathe normally or stop if this feels uncomfortable.' }),
    'box breathing': Object.freeze({ label: 'Box breathing', title: 'Follow a comfortable rhythm', caption: 'The pauses are optional. Let your breathing return to normal whenever you prefer.' }),
    'deep belly breathing': Object.freeze({ label: 'Diaphragmatic breathing', title: 'Notice an ordinary breath', caption: 'There is no need to breathe deeply or change your pace.' }),
    'body scan meditation': Object.freeze({ label: 'Body scan', title: 'Notice, without needing to change', caption: 'Stay comfortable, skip any area, or stop at any time.' }),
    'mindful observation': Object.freeze({ label: 'Mindful observation', title: 'Notice one detail at a time', caption: 'Looking is enough. There is no need to touch or describe anything.' }),
    '5 minute meditation': Object.freeze({ label: 'Short meditation', title: 'Let attention return gently', caption: 'Keep your eyes open if you prefer; breathing stays natural.' }),
    '5 4 3 2 1 grounding': Object.freeze({ label: 'Sensory grounding', title: 'Notice what is around you', caption: 'You do not need to type or record anything. You can skip any sense.' }),
    'grounding technique 5 4 3 2 1': Object.freeze({ label: 'Sensory grounding', title: 'Notice what is around you', caption: 'You do not need to type or record anything. You can skip any sense.' }),
    'feet on ground': Object.freeze({ label: 'Grounding', title: 'Notice the support beneath you', caption: 'Stay seated if you prefer; there is no need to press or move.' }),
    'cold water splash': Object.freeze({ label: 'Optional sensory cue', title: 'Choose a comfortable option', caption: 'Use only mildly cool water if it is comfortable. Avoid ice and extreme temperatures.' }),
    'progressive muscle relaxation': Object.freeze({ label: 'Muscle relaxation', title: 'Choose gentle release', caption: 'Tensing is optional. Never squeeze painfully; release-only is available.' }),
    journaling: Object.freeze({ label: 'Private reflection', title: 'Write only what you choose', caption: 'Your words remain in this open page. They are not saved or sent.' }),
    'expressive journaling': Object.freeze({ label: 'Private reflection', title: 'Write only what you choose', caption: 'Stop if writing feels overwhelming. Your words are not saved or sent.' }),
    'take a walk': Object.freeze({ label: 'Comfortable movement', title: 'Choose a pace that suits you', caption: 'There is no required speed or distance. Adjust or stop whenever you choose.' }),
    'physical activity': Object.freeze({ label: 'Accessible movement', title: 'Choose a movement that fits', caption: 'A seated option is available. There is no required pace or distance.' }),
    'cognitive reframing': Object.freeze({ label: 'Cognitive reframing', title: 'Make room for another possibility', caption: 'A balanced alternative does not need to be positive or certain.' }),
});

function practiceNameKey(name = '') {
    return String(name).toLocaleLowerCase().replace(/[^\p{L}\p{N}]+/gu, ' ').trim();
}

function practiceMediaForPage(name = '') {
    const toolkit = document.getElementById('coping-toolkit');
    return toolkit?.dataset.demonstrationsEnabled === 'true'
        ? configuredPracticeMediaFor(name)
        : null;
}

function configuredPracticeMediaFor(name = '') {
    return PRACTICE_MEDIA[practiceNameKey(name)] || null;
}

export function practiceGuidanceFor(name = '') {
    return PRACTICE_GUIDANCE[practiceNameKey(name)] || Object.freeze({
        label: 'Guided practice',
        title: 'Take the activity one step at a time',
        caption: 'Use the written instructions below; pause or stop whenever you choose.',
    });
}

export function practiceMediaFor(name = '', enabled = true) {
    return enabled ? PRACTICE_MEDIA[practiceNameKey(name)] || null : null;
}

export function practiceSpriteStateFor(name = '', stateKey = '') {
    return practiceMediaFor(name)?.animation.states[stateKey] || null;
}

export function spriteFrameAt(state, elapsedMs = 0) {
    if (!state) return null;
    if (state.playbackMode === 'static') return state.restingPose;

    const frameCount = state.endFrame - state.startFrame + 1;
    if (frameCount <= 0 || state.sourceFrameRate <= 0) return state.restingPose;
    const elapsedFrames = Math.floor(Math.max(0, elapsedMs) * state.sourceFrameRate / 1000);

    if (state.playbackMode === 'loop' && state.loop) {
        return state.startFrame + (elapsedFrames % frameCount);
    }

    if (state.playbackMode === 'once' && elapsedFrames < frameCount) {
        return state.startFrame + elapsedFrames;
    }

    return state.restingPose;
}

export function tutorialEmbedUrl(tutorialId) {
    const tutorial = PRACTICE_TUTORIALS[tutorialId];
    return tutorial
        ? `https://www.youtube-nocookie.com/embed/${tutorial.videoId}?rel=0&modestbranding=1&playsinline=1`
        : null;
}

export function resolvePracticeMode(name = '', category = '') {
    const normalizedName = String(name).toLocaleLowerCase().replace(/[^\p{L}\p{N}]+/gu, ' ');
    const normalizedCategory = String(category).toLocaleLowerCase().replace(/[_-]+/g, ' ');

    if (/journal|expressive writ/.test(normalizedName)) return 'journal';
    if (/cognitive reframe|reframing/.test(normalizedName)) return 'reframe';
    if (/cold water/.test(normalizedName)) return 'water';
    if (/feet on ground/.test(normalizedName)) return 'feet';
    if (/body scan/.test(normalizedName)) return 'body-scan';
    if (/mindful observation/.test(normalizedName)) return 'observation';
    if (/5 minute meditation|mindful meditation/.test(normalizedName)) return 'meditation';
    if (/progressive muscle|muscle relaxation/.test(normalizedName)) return 'muscle';
    if (/physical activity|take a walk|walking/.test(normalizedName)) return 'movement';
    if (/ground|5 4 3 2 1/.test(normalizedName) || normalizedCategory.includes('ground')) return 'grounding';
    if (/breath/.test(normalizedName) || normalizedCategory.includes('breath')) return 'breathing';

    return 'guided';
}

export function breathingPhaseAt(elapsedMs, phases = BREATHING_PHASES) {
    const totalMs = phases.reduce((sum, item) => sum + item.seconds * 1000, 0);
    const positionMs = ((Math.max(0, elapsedMs) % totalMs) + totalMs) % totalMs;
    let phaseStartMs = 0;

    for (let index = 0; index < phases.length; index += 1) {
        const phase = phases[index];
        const phaseMs = phase.seconds * 1000;
        if (positionMs < phaseStartMs + phaseMs) {
            const withinPhaseMs = positionMs - phaseStartMs;
            return {
                index,
                phase,
                remainingSeconds: Math.max(1, Math.ceil((phaseMs - withinPhaseMs) / 1000)),
                fraction: withinPhaseMs / phaseMs,
                cycleFraction: positionMs / totalMs,
            };
        }
        phaseStartMs += phaseMs;
    }

    return { index: 0, phase: phases[0], remainingSeconds: phases[0].seconds, fraction: 0, cycleFraction: 0 };
}

function initCopingRunner() {
    const dialog = document.getElementById('copingPracticeRunner');
    if (!dialog || dialog.dataset.runnerReady === 'true') return;
    dialog.dataset.runnerReady = 'true';
    const pageScroller = dialog.closest('.app-main');
    document.body.append(dialog);

    const shell = dialog.querySelector('.coping-runner-shell');
    const panel = dialog.querySelector('.coping-runner-panel');
    const stage = dialog.querySelector('[data-runner-stage]');
    const runnerOptions = dialog.querySelector('[data-runner-options]');
    const runnerModeOptions = dialog.querySelector('[data-runner-mode-options]');
    const runnerGuide = dialog.querySelector('[data-runner-guide]');
    const visual = dialog.querySelector('[data-runner-visual]');
    const stageCopy = dialog.querySelector('.runner-stage-copy');
    const title = dialog.querySelector('[data-runner-title]');
    const stageTitle = dialog.querySelector('[data-runner-stage-title]');
    const stageCaption = dialog.querySelector('[data-runner-stage-caption]');
    const panelTitle = dialog.querySelector('[data-runner-panel-title]');
    const panelCaption = dialog.querySelector('[data-runner-panel-caption]');
    const noDemonstration = dialog.querySelector('[data-runner-no-demonstration]');
    const phaseCount = dialog.querySelector('[data-runner-phase-count]');
    const status = dialog.querySelector('[data-runner-status]');
    const mediaActions = dialog.querySelector('[data-runner-media-actions]');
    const mediaNote = dialog.querySelector('[data-runner-media-note]');
    const content = dialog.querySelector('[data-runner-content]');
    const sourceInstructions = dialog.querySelector('[data-runner-source-instructions]');
    const modeControls = dialog.querySelector('[data-runner-mode-controls]');
    const progressWrap = dialog.querySelector('[data-runner-progress-wrap]');
    const progressLabel = dialog.querySelector('[data-runner-progress-label]');
    const progressTrack = dialog.querySelector('[data-runner-progress-track]');
    const progressBar = dialog.querySelector('[data-runner-progress]');
    const tutorialButton = dialog.querySelector('[data-runner-tutorial]');
    const tutorialLayer = dialog.querySelector('[data-runner-tutorial-layer]');
    const tutorialTitle = dialog.querySelector('[data-runner-tutorial-title]');
    const tutorialFrame = dialog.querySelector('[data-runner-tutorial-frame]');
    const tutorialCredit = dialog.querySelector('[data-runner-tutorial-credit]');
    const tutorialLink = dialog.querySelector('[data-runner-tutorial-link]');
    const tutorialBack = dialog.querySelector('[data-runner-tutorial-back]');
    const tutorialProgress = dialog.querySelector('[data-runner-tutorial-progress]');
    const tutorialStepLabel = dialog.querySelector('[data-runner-tutorial-step-label]');
    const tutorialStepText = dialog.querySelector('[data-runner-tutorial-step-text]');
    const tutorialPrev = dialog.querySelector('[data-runner-tutorial-prev]');
    const tutorialNext = dialog.querySelector('[data-runner-tutorial-next]');
    const tutorialVideos = dialog.querySelector('[data-runner-tutorial-videos]');
    const videoLayer = dialog.querySelector('[data-runner-video-layer]');
    const videoFrame = dialog.querySelector('[data-runner-video-frame]');
    const videoTitle = dialog.querySelector('[data-runner-video-title]');
    const videoClose = dialog.querySelector('[data-runner-video-close]');
    const startButton = dialog.querySelector('[data-runner-start]');
    const pauseButton = dialog.querySelector('[data-runner-pause]');
    const resumeButton = dialog.querySelector('[data-runner-resume]');
    const stopButton = dialog.querySelector('.runner-button-stop[data-runner-stop]');

    const groundingSteps = [
        { count: 5, sense: 'things you see', label: 'Look around and notice five things you can see.', symbol: 'See' },
        { count: 4, sense: 'things you feel', label: 'Notice four things you can feel, such as a surface or the air.', symbol: 'Feel' },
        { count: 3, sense: 'things you hear', label: 'Notice three sounds, near or far.', symbol: 'Hear' },
        { count: 2, sense: 'things you smell', label: 'If comfortable, notice two scents. You can skip this step.', symbol: 'Smell' },
        { count: 1, sense: 'thing you taste', label: 'If comfortable, notice one taste. You can skip this step.', symbol: 'Taste' },
    ];
    const muscleGroups = ['Hands and forearms', 'Shoulders', 'Face and jaw', 'Abdomen', 'Legs', 'Feet'];
    const groundingSpriteStages = ['see', 'feel', 'hear', 'smell', 'taste'];
    const reframeSteps = [
        { key: 'thought', title: 'Notice the thought', label: 'Write a thought you would like to look at, or skip this step.' },
        { key: 'alternative', title: 'Consider another possibility', label: 'Try a fairer or more balanced alternative; it does not need to be positive or certain.' },
    ];
    const guidedSequences = {
        'body-scan': [
            { title: 'Face and jaw', label: 'Notice an ordinary sensation around your face or jaw. You do not need to change it.' },
            { title: 'Shoulders', label: 'Notice how your shoulders feel, or skip this area if it is uncomfortable.' },
            { title: 'Arms and hands', label: 'Notice contact, warmth, or another neutral sensation in your arms or hands.' },
            { title: 'Chest and abdomen', label: 'Let breathing remain natural. You can move on without focusing on this area.' },
            { title: 'Legs and feet', label: 'Notice the support beneath your legs or feet, then finish whenever you choose.' },
        ],
        observation: [
            { title: 'Choose an object', label: 'Look at an object that feels comfortable to notice. You can change objects or stop.' },
            { title: 'Notice its shape', label: 'Notice its overall shape or one part of it, without needing to name it.' },
            { title: 'Notice color and light', label: 'Notice a color, shadow, or reflection. There is no need to find anything special.' },
            { title: 'Notice one detail', label: 'Notice an edge, pattern, or texture from where you are. You do not need to touch it.' },
            { title: 'Return to the wider view', label: 'Let your attention widen to the room, or finish the practice now.' },
        ],
        meditation: [
            { title: 'Settle in', label: 'Choose a comfortable position. Your eyes may stay open or close if that feels right.' },
            { title: 'Notice an ordinary breath', label: 'Notice breathing as it is. There is no need to deepen, slow, or control it.' },
            { title: 'Return gently', label: 'If attention wanders, notice that without judgment and return only if you want.' },
        ],
        feet: [
            { title: 'Notice contact', label: 'Notice where your feet meet the floor or another surface. Stay seated if you prefer.' },
            { title: 'Notice support', label: 'Notice the support beneath you. There is no need to push or change your posture.' },
            { title: 'Release pressure', label: 'Let your feet rest naturally. Finish whenever you choose.' },
        ],
        water: [
            { title: 'Choose a comfortable option', label: 'If it feels safe and comfortable, use mildly cool water on your hands. Do not use ice or extreme temperatures.' },
            { title: 'Pause or choose another practice', label: 'Stop if uncomfortable. You can choose feet-on-ground instead, or finish now.' },
        ],
    };
    const reduceMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)');
    const visualViewport = window.visualViewport;

    let active = null;
    let runnerState = 'idle';
    let rafId = null;
    let startedAt = 0;
    let elapsedBeforeRun = 0;
    let lastAnnouncedPhase = '';
    let restoreFocus = null;
    let savedScrollY = 0;
    let phaseLiveRegion = null;
    let journalClock = null;
    let tutorialStepIndex = 0;
    let tutorialSteps = [];
    const inertTargets = new Map();

    function syncRunnerViewport() {
        const sync = () => {
            const heights = [visualViewport?.height, window.innerHeight].filter((height) => Number.isFinite(height) && height > 0);
            const height = heights.length ? Math.min(...heights) : 0;
            const top = Number.isFinite(visualViewport?.offsetTop) ? visualViewport.offsetTop : 0;
            if (height > 0) dialog.style.setProperty('--runner-viewport-height', `${Math.round(height)}px`);
            dialog.style.setProperty('--runner-viewport-top', `${Math.round(top)}px`);
        };
        sync();
        window.requestAnimationFrame(sync);
    }

    visualViewport?.addEventListener('resize', syncRunnerViewport);
    visualViewport?.addEventListener('scroll', syncRunnerViewport);
    window.addEventListener('resize', syncRunnerViewport);

    const make = (tag, className, text = '') => {
        const element = document.createElement(tag);
        if (className) element.className = className;
        if (text !== '') element.textContent = text;
        return element;
    };

    const button = (label, action, className = 'runner-button') => {
        const element = make('button', className, label);
        element.type = 'button';
        element.dataset.runnerAction = action;
        return element;
    };

    const iconButton = (label, action, path) => {
        const element = make('button', 'runner-icon-button runner-step-arrow');
        element.type = 'button';
        element.dataset.runnerAction = action;
        element.dataset.requiresRunning = 'true';
        element.setAttribute('aria-label', label);
        element.title = label;
        element.innerHTML = `<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="${path}" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>`;
        return element;
    };

    function updateIconButton(element, label, action, path) {
        element.setAttribute('aria-label', label);
        element.title = label;
        element.dataset.runnerAction = action;
        element.innerHTML = `<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="${path}" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>`;
    }

    function setStatus(message) {
        status.textContent = message;
    }

    function initializeActivityPreviews() {
        document.querySelectorAll('[data-activity-card]').forEach((card) => {
            const launch = card.matches?.('[data-activity-launch]')
                ? card
                : card.querySelector('[data-activity-launch]');
            const preview = card.querySelector('[data-activity-preview-image]');
            const label = card.querySelector('[data-activity-media-label]');
            const name = launch?.dataset.activityName;
            const media = practiceMediaForPage(name);

            if (!preview || !label) return;
            if (!media) {
                card.classList.add('activity-card--written');
                label.textContent = configuredPracticeMediaFor(name)
                    ? 'Demonstration pending distribution clearance.'
                    : 'Written guidance only.';
                return;
            }

            card.classList.remove('activity-card--written');
            preview.src = media.poster;
            preview.hidden = false;
            label.textContent = 'Animation demonstration';
        });

        const featured = document.querySelector('[data-featured-preview]');
        const featuredLaunch = document.querySelector('.coping-featured [data-activity-launch]');
        if (featured && featuredLaunch) {
            const preview = featured.querySelector('[data-featured-preview-image]');
            const media = practiceMediaForPage(featuredLaunch.dataset.activityName);
            if (preview && media) {
                preview.src = media.poster;
                preview.hidden = false;
            }
        }
    }

    function setProgress(value, enabled = true, label = '') {
        progressWrap.hidden = !enabled;
        progressLabel.textContent = label;
        const progress = Math.max(0, Math.min(100, value));
        progressBar.style.width = `${progress}%`;
        progressTrack.setAttribute('aria-valuenow', String(Math.round(progress)));
    }

    initializeActivityPreviews();

    function initializeCopingTabs() {
        const tabs = [...document.querySelectorAll('[data-coping-tab]')];
        const panels = [...document.querySelectorAll('[data-coping-panel]')];
        if (!tabs.length || !panels.length) return;

        const setTab = (name, focus = false) => {
            tabs.forEach((tab) => {
                const active = tab.dataset.copingTab === name;
                tab.classList.toggle('is-active', active);
                tab.setAttribute('aria-selected', String(active));
                tab.tabIndex = active ? 0 : -1;
                if (active && focus) tab.focus();
            });
            panels.forEach((panel) => {
                panel.hidden = panel.dataset.copingPanel !== name;
            });
            if (name === 'videos') initializeVideoResources();
        };

        tabs.forEach((tab, index) => {
            tab.addEventListener('click', () => setTab(tab.dataset.copingTab));
            tab.addEventListener('keydown', (event) => {
                if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
                event.preventDefault();
                let nextIndex = index;
                if (event.key === 'ArrowLeft') nextIndex = (index - 1 + tabs.length) % tabs.length;
                if (event.key === 'ArrowRight') nextIndex = (index + 1) % tabs.length;
                if (event.key === 'Home') nextIndex = 0;
                if (event.key === 'End') nextIndex = tabs.length - 1;
                setTab(tabs[nextIndex].dataset.copingTab, true);
            });
        });
    }

    function initializeVideoResources() {
        const panel = document.querySelector('[data-coping-panel="videos"]');
        if (!panel || panel.dataset.initialized === 'true') return;
        panel.dataset.initialized = 'true';

        const searchUrl = panel.dataset.videoSearchUrl;
        const form = panel.querySelector('[data-coping-video-search]');
        const input = panel.querySelector('[data-coping-video-query]');
        const clearButton = panel.querySelector('[data-coping-video-clear]');
        const status = panel.querySelector('[data-coping-video-status]');
        const heading = panel.querySelector('[data-coping-video-heading]');
        const headingTitle = panel.querySelector('[data-coping-video-heading-title]');
        const headingCopy = panel.querySelector('[data-coping-video-heading-copy]');
        const grid = panel.querySelector('[data-coping-video-grid]');
        const loadMore = panel.querySelector('[data-coping-video-load-more]');
        const dialog = document.querySelector('[data-coping-video-dialog]');
        const dialogTitle = dialog?.querySelector('[data-coping-video-dialog-title]');
        const player = dialog?.querySelector('[data-coping-video-player]');
        const videoTitle = dialog?.querySelector('[data-coping-video-dialog-video-title]');
        const videoChannel = dialog?.querySelector('[data-coping-video-dialog-channel]');
        const videoDescription = dialog?.querySelector('[data-coping-video-dialog-description]');
        const sourceLink = dialog?.querySelector('[data-coping-video-dialog-source]');
        const closeButton = dialog?.querySelector('[data-coping-video-dialog-close]');
        let page = 1;
        let currentQuery = '';
        let cache = new Map();
        let lastTrigger = null;

        const setStatus = (message, show = true) => {
            status.hidden = !show;
            status.textContent = message;
        };

        const reviewedChannel = (channel = '') => /ucla|mayo|harvard|stanford|nhs|kaiser|cleveland|johns hopkins|mental health america|camh|world health|mindful.org|headspace/i.test(channel);

        const openVideo = (item, trigger) => {
            if (!dialog || typeof dialog.showModal !== 'function' || !item.video_id || !item.embeddable) return;
            lastTrigger = trigger;
            dialogTitle.textContent = 'Video Tutorial';
            videoTitle.textContent = item.title || 'YouTube video';
            videoChannel.textContent = item.channel ? `Channel: ${item.channel}` : 'Channel: YouTube';
            videoDescription.textContent = item.description || item.summary || '';
            sourceLink.href = item.source_url || item.url || `https://www.youtube.com/watch?v=${encodeURIComponent(item.video_id)}`;
            sourceLink.hidden = false;
            player.replaceChildren();
            const iframe = document.createElement('iframe');
            iframe.title = `YouTube video: ${item.title || 'video'}`;
            iframe.src = `https://www.youtube-nocookie.com/embed/${encodeURIComponent(item.video_id)}?enablejsapi=1&origin=${encodeURIComponent(window.location.origin)}&autoplay=1&mute=1&controls=1&playsinline=1&rel=0&modestbranding=1`;
            iframe.loading = 'eager';
            iframe.referrerPolicy = 'strict-origin-when-cross-origin';
            iframe.allow = 'accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture; web-share';
            iframe.allowFullscreen = true;
            player.append(iframe);
            dialog.showModal();
            closeButton?.focus();
        };

        const closeVideo = () => {
            if (dialog?.open) dialog.close();
        };
        dialog?.addEventListener('close', () => {
            player?.replaceChildren();
            if (lastTrigger?.isConnected) lastTrigger.focus();
            lastTrigger = null;
        });
        dialog?.addEventListener('click', (event) => {
            if (event.target === dialog) closeVideo();
        });
        closeButton?.addEventListener('click', closeVideo);

        const renderVideos = (items, append = false) => {
            if (!append) grid.replaceChildren();
            if (!items.length) {
                if (!append) setStatus('No eligible YouTube videos were returned. Try another wellness topic.');
                heading.hidden = false;
                headingTitle.textContent = 'No matching videos';
                return;
            }
            setStatus('', false);
            heading.hidden = false;
            headingTitle.textContent = append ? 'More video resources' : (currentQuery ? 'Search results' : 'Featured tutorials');
            headingCopy.textContent = append ? 'Additional real YouTube results.' : 'Real educational videos from eligible wellness sources.';

            items.forEach((item) => {
                const thumbnailUrl = item.image || item.thumbnail;
                if (!item.video_id || !thumbnailUrl) return;
                const card = document.createElement('article');
                card.className = 'coping-video-card';
                card.tabIndex = 0;
                card.setAttribute('role', 'button');
                card.setAttribute('aria-label', `Play ${item.title || 'YouTube video'}`);

                const thumbnail = document.createElement('div');
                thumbnail.className = 'coping-video-thumbnail';
                const image = document.createElement('img');
                image.src = thumbnailUrl;
                image.alt = `YouTube thumbnail for ${item.title || 'wellness tutorial'}`;
                image.loading = 'lazy';
                thumbnail.append(image);
                if (item.duration) {
                    const duration = document.createElement('span');
                    duration.className = 'coping-video-duration';
                    duration.textContent = item.duration;
                    thumbnail.append(duration);
                }

                const copy = document.createElement('div');
                copy.className = 'coping-video-copy';
                const badge = document.createElement('span');
                badge.className = 'coping-video-source-badge';
                badge.textContent = reviewedChannel(item.channel) ? 'Reviewed institution or organization' : 'Educational YouTube source';
                const title = document.createElement('h3');
                title.textContent = item.title || 'YouTube video';
                const channel = document.createElement('p');
                channel.textContent = item.channel || 'YouTube';
                copy.append(badge, title, channel);

                card.append(thumbnail, copy);
                const play = () => openVideo(item, card);
                card.addEventListener('click', play);
                card.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        play();
                    }
                });
                grid.append(card);
            });
        };

        const searchVideos = async (query, nextPage = 1, append = false) => {
            const trimmed = query.trim();
            if (!trimmed) return;
            currentQuery = trimmed;
            input.value = trimmed;
            clearButton.hidden = false;
            const cacheKey = `${nextPage}:${trimmed.toLocaleLowerCase()}`;
            setStatus(nextPage === 1 ? 'Loading eligible YouTube videos...' : 'Loading more videos...');
            heading.hidden = true;
            try {
                let data = cache.get(cacheKey);
                if (!data) {
                    const params = new URLSearchParams({
                        q: trimmed,
                        page: String(nextPage),
                        public_sources: '0',
                        videos: '1',
                        research: '0',
                    });
                    const response = await fetch(`${searchUrl}?${params.toString()}`, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });
                    if (!response.ok) throw new Error('YouTube search request failed');
                    data = await response.json();
                    cache.set(cacheKey, data);
                }
                const providerErrors = data.provider_errors?.videos || [];
                if (providerErrors.length) {
                    setStatus(providerErrors[0].replace(/YOUTUBE_DATA_API_KEY[^.]*\.?/i, 'YouTube videos are temporarily unavailable.'));
                    heading.hidden = true;
                    loadMore.hidden = true;
                    return;
                }
                const items = (data.videos || []).filter((item) => item.video_id && item.embeddable !== false);
                renderVideos(items, append);
                const hasMore = nextPage < (data.local?.pagination?.last_page || nextPage + (items.length >= 8 ? 1 : 0));
                loadMore.hidden = !hasMore;
            } catch (_error) {
                setStatus('YouTube resources are temporarily unavailable. Please try again later.');
                heading.hidden = true;
                loadMore.hidden = true;
            }
        };

        form.addEventListener('submit', (event) => {
            event.preventDefault();
            page = 1;
            searchVideos(input.value, 1, false);
        });
        clearButton.addEventListener('click', () => {
            input.value = '';
            currentQuery = '';
            clearButton.hidden = true;
            page = 1;
            heading.hidden = true;
            grid.replaceChildren();
            setStatus('', false);
            loadMore.hidden = true;
        });
        panel.querySelectorAll('[data-video-topic]').forEach((topic) => {
            topic.addEventListener('click', () => {
                page = 1;
                searchVideos(topic.dataset.videoTopic, 1, false);
            });
        });
        loadMore.addEventListener('click', () => {
            page += 1;
            searchVideos(currentQuery, page, true);
        });

        const loadFeaturedVideos = async () => {
            const queries = [
                'UCLA breathing exercise',
                'UCLA progressive muscle relaxation',
                'UCLA mindfulness grounding',
            ];
            setStatus('Loading reviewed wellness tutorials...');
            heading.hidden = true;
            const merged = new Map();
            for (const query of queries) {
                try {
                    const params = new URLSearchParams({
                        q: query,
                        page: '1',
                        public_sources: '0',
                        videos: '1',
                        research: '0',
                    });
                    const response = await fetch(`${searchUrl}?${params.toString()}`, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });
                    if (!response.ok) continue;
                    const data = await response.json();
                    (data.videos || []).forEach((item) => {
                        if (item.video_id && item.embeddable !== false && (item.image || item.thumbnail) && !merged.has(item.video_id)) {
                            merged.set(item.video_id, item);
                        }
                    });
                } catch (_error) {
                    // Keep the collection empty rather than fabricating fallback results.
                }
            }
            const items = [...merged.values()].slice(0, 9);
            if (!items.length) {
                setStatus('YouTube resources are temporarily unavailable. Choose a topic or try a search again.');
                heading.hidden = true;
                loadMore.hidden = true;
                return;
            }
            currentQuery = '';
            input.value = '';
            clearButton.hidden = true;
            renderVideos(items, false);
            loadMore.hidden = true;
        };

        loadFeaturedVideos();
    }

    initializeCopingTabs();

    const syncRunnerPanelCopy = () => {
        if (panelTitle) panelTitle.textContent = stageTitle?.textContent || 'Current stage';
        if (panelCaption) panelCaption.textContent = stageCaption?.textContent || '';
    };
    syncRunnerPanelCopy();
    if (typeof MutationObserver !== 'undefined') {
        const panelCopyObserver = new MutationObserver(syncRunnerPanelCopy);
        if (stageTitle) panelCopyObserver.observe(stageTitle, { childList: true, characterData: true, subtree: true });
        if (stageCaption) panelCopyObserver.observe(stageCaption, { childList: true, characterData: true, subtree: true });
    }

    function setBackgroundInert(inert) {
        if (inert) {
            [...document.body.children].filter((element) => element !== dialog && 'inert' in element).forEach((element) => {
                inertTargets.set(element, element.inert);
                element.inert = true;
            });
            return;
        }
        inertTargets.forEach((wasInert, element) => {
            if (element.isConnected) element.inert = wasInert;
        });
        inertTargets.clear();
    }

    function setState(nextState, message) {
        runnerState = nextState;
        stage.dataset.runnerState = nextState;
        startButton.hidden = !['idle', 'completed'].includes(nextState);
        startButton.querySelector('span').textContent = nextState === 'completed' ? 'Start again' : 'Start practice';
        pauseButton.hidden = nextState !== 'running';
        resumeButton.hidden = nextState !== 'paused';
        stopButton.hidden = !['running', 'paused'].includes(nextState);
        if (message) setStatus(message);
        modeControls.querySelectorAll('[data-requires-running]').forEach((control) => {
            control.disabled = !['running', 'paused'].includes(nextState);
        });
    }

    function cancelFrame() {
        if (rafId !== null) {
            window.cancelAnimationFrame(rafId);
            rafId = null;
        }
    }

    function currentElapsed(now = performance.now()) {
        return elapsedBeforeRun + (runnerState === 'running' ? Math.max(0, now - startedAt) : 0);
    }

    function currentSpriteState() {
        return active?.media?.animation.states[active.spriteStageKey] || null;
    }

    function updateMediaActions() {
        if (!active?.refs.mediaReplay || !active.refs.spriteToggle) return;
        const replay = active.refs.mediaReplay;
        const toggle = active.refs.spriteToggle;
        const videoMode = active.mediaMode === 'video';
        const state = currentSpriteState();
        replay.disabled = !videoMode && (!state || state.playbackMode === 'static');
        toggle.querySelector('span').textContent = videoMode ? 'Frames' : 'Video';
        toggle.setAttribute('aria-label', videoMode ? 'Return to the stage animation' : 'Play optional demonstration video');
        toggle.setAttribute('aria-pressed', String(videoMode));
    }

    function setMediaNote(message) {
        mediaNote.textContent = message;
        mediaNote.hidden = message === '';
    }

    function mediaNoteForStage() {
        if (!active?.media) return '';
        if (active.mode === 'breathing') {
            return 'The supplied sprite segment changes with the breathing phase; follow the comfort-based written pace and stop if uncomfortable.';
        }
        if (active.mode === 'muscle' && active.stepIndex > 0) {
            return 'No matching pose was supplied for this muscle group; the illustration is still.';
        }
        if (active.mode === 'journal') {
            return 'Still writing pose; animation is intentionally off while you write.';
        }
        if (active.mode === 'reframe') {
            return 'Illustrative callouts only; they do not evaluate your thought.';
        }
        if (active.mode === 'movement') {
            return 'Walking is one optional example, not a speed or distance target.';
        }
        return active.media.note;
    }

    function selectSpriteStage(stateKey, elapsedMs = currentElapsed()) {
        if (!active?.media?.animation.states[stateKey]) return;

        if (active.mediaMode === 'video') {
            active.refs.practiceVideo.pause();
            active.refs.practiceVideo.hidden = true;
            active.refs.spriteCanvas.hidden = false;
            active.mediaMode = 'sprite';
            updateMediaActions();
        }

        if (active.spriteStageKey === stateKey) {
            setMediaNote(mediaNoteForStage());
            return;
        }
        active.spriteStageKey = stateKey;
        active.spriteStageStartedElapsed = elapsedMs;
        setMediaNote(mediaNoteForStage());
        renderSpriteFrame(elapsedMs);
        updateMediaActions();
        scheduleFrame();
    }

    function makeToolbarButton(label, action, iconMarkup) {
        const element = button('', action, 'runner-button runner-button-secondary runner-toolbar-button');
        element.setAttribute('aria-label', label);
        element.title = label;
        element.innerHTML = `${iconMarkup}<span>${label}</span>`;
        return element;
    }

    function buildVisual(mode) {
        visual.replaceChildren();
        stage.dataset.mode = mode;
        const guidance = practiceGuidanceFor(active.name);
        stageTitle.textContent = guidance.title;
        stageCaption.textContent = guidance.caption;
        noDemonstration.hidden = Boolean(active.media);
        noDemonstration.textContent = active.media
            ? ''
            : configuredPracticeMediaFor(active.name)
                ? 'Animation pending distribution clearance.'
                : 'No matching animation was supplied; continue with the written guidance.';
        stage.dataset.hasMedia = active.media ? 'true' : 'false';
        shell.classList.toggle('coping-runner-shell--no-media', !active.media);

        if (mode === 'breathing') {
            active.phases = /4\s*7\s*8|4-7-8/i.test(active.name)
                ? [
                    { label: 'Gentle inhale', seconds: 4, kind: 'inhale' },
                    { label: 'Optional hold', seconds: 7, kind: 'hold' },
                    { label: 'Gentle exhale', seconds: 8, kind: 'exhale' },
                ]
                : /deep belly|diaphragmatic/i.test(active.name)
                    ? [
                        { label: 'Gentle inhale', seconds: 4, kind: 'inhale' },
                        { label: 'Gentle exhale', seconds: 6, kind: 'exhale' },
                    ]
                    : BREATHING_PHASES;
        }

        buildPracticeMedia();
        setMediaNote(mediaNoteForStage());
    }

    function buildPracticeMedia() {
        const media = active.media;
        if (!media) {
            mediaActions.replaceChildren();
            mediaActions.hidden = true;
            mediaNote.hidden = true;
            return;
        }

        const player = make('div', 'runner-media-player');
        const video = make('video', 'runner-media-video');
        video.controls = true;
        video.loop = false;
        video.muted = true;
        video.playsInline = true;
        video.preload = 'none';
        video.poster = media.poster;
        video.src = media.video;
        video.tabIndex = 0;
        video.setAttribute('aria-label', `${media.label} demonstration video`);
        video.setAttribute('aria-describedby', 'runnerStageCaption runnerMediaNote');
        video.hidden = true;

        const canvas = make('canvas', 'runner-media-sprite');
        canvas.width = media.cellSize * 2;
        canvas.height = media.cellSize * 2;
        canvas.setAttribute('role', 'img');
        canvas.setAttribute('aria-label', `${media.label} illustrative sprite scene`);

        const replay = makeToolbarButton(
            'Replay',
            'media-replay',
            '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4.5 11a7.5 7.5 0 1 1 2.2 5.3M4.5 5.5V11H10" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>',
        );
        const toggle = makeToolbarButton(
            'Play optional demonstration video',
            'media-toggle',
            '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 6.5h11.5v11H4zM16 10l4-2v8l-4-2z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>',
        );
        replay.dataset.runnerAction = 'media-replay';
        mediaActions.replaceChildren(replay, toggle);
        mediaActions.hidden = false;
        player.append(video, canvas);
        visual.append(player);

        active.mediaMode = 'sprite';
        active.spriteStageStartedElapsed = 0;
        active.refs.practiceVideo = video;
        active.refs.spriteCanvas = canvas;
        active.refs.videoPlayer = player;
        active.refs.spriteToggle = toggle;
        active.refs.mediaReplay = replay;

        video.addEventListener('error', () => {
            if (active?.refs.practiceVideo !== video || active.mediaMode !== 'video') return;
            showFramePreview(true);
        });
        video.addEventListener('ended', () => {
            if (active?.refs.practiceVideo === video && active.mediaMode === 'video') {
                setStatus('Optional video ended. Replay it, or return to the stage animation.');
            }
        });

        updateMediaActions();
        loadSpriteSheet(active).then(() => {
            if (active?.refs.spriteCanvas === canvas) renderSpriteFrame(currentElapsed());
        }).catch((error) => {
            if (active?.refs.spriteCanvas !== canvas) return;
            canvas.hidden = true;
            noDemonstration.textContent = 'The sprite could not be loaded. The optional video remains available.';
            noDemonstration.hidden = false;
            setStatus(error.message);
        });
    }

    function loadSpriteSheet(practice) {
        if (practice.refs.spriteImage) return Promise.resolve(practice.refs.spriteImage);
        if (practice.refs.spriteLoad) return practice.refs.spriteLoad;

        const image = new Image();
        practice.refs.spriteImage = image;
        practice.refs.spriteLoad = new Promise((resolve, reject) => {
            image.onload = () => resolve(image);
            image.onerror = () => reject(new Error('The supplied sprite sheet could not be loaded.'));
            image.src = practice.media.sprite;
        });

        return practice.refs.spriteLoad;
    }

    function renderSpriteFrame(elapsedMs = currentElapsed()) {
        if (!active?.media || active.mediaMode !== 'sprite' || !active.refs.spriteImage?.complete) return;

        const canvas = active.refs.spriteCanvas;
        const context = canvas?.getContext('2d');
        const state = currentSpriteState();
        if (!context || !state) return;

        const stateElapsed = Math.max(0, elapsedMs - active.spriteStageStartedElapsed);
        const reducedMotionFrame = reduceMotion?.matches && !active.allowMotion
            ? state.restingPose
            : spriteFrameAt(state, stateElapsed);
        const frameIndex = Math.max(0, Math.min(active.media.frameCount - 1, reducedMotionFrame - 1));
        const sourceX = (frameIndex % active.media.columns) * active.media.cellSize;
        const sourceY = Math.floor(frameIndex / active.media.columns) * active.media.cellSize;
        context.clearRect(0, 0, canvas.width, canvas.height);
        context.drawImage(
            active.refs.spriteImage,
            sourceX,
            sourceY,
            active.media.cellSize,
            active.media.cellSize,
            0,
            0,
            canvas.width,
            canvas.height,
        );
    }

    function showFramePreview(automaticFallback = false) {
        if (!active?.media) return;
        const practice = active;
        practice.mediaMode = 'sprite';
        practice.refs.practiceVideo?.pause();
        if (practice.refs.practiceVideo && practice.refs.videoPlayer) {
            practice.refs.videoPlayer.append(practice.refs.practiceVideo);
            practice.refs.practiceVideo.hidden = true;
        }
        if (videoLayer) videoLayer.hidden = true;
        if (practice.refs.spriteCanvas) practice.refs.spriteCanvas.hidden = false;
        if (shell) shell.inert = false;
        updateMediaActions();
        renderSpriteFrame(currentElapsed());
        scheduleFrame();
        setStatus(automaticFallback
            ? 'The video is unavailable. The stage-specific sprite is shown instead.'
            : runnerState === 'paused'
                ? 'Returned to the saved stage. Resume when you are ready.'
                : 'Stage-specific sprite selected.');
    }

    function playPracticeVideo() {
        const video = active?.refs?.practiceVideo;
        if (!video || video.error) return;

        let playback;
        try {
            playback = video.play();
        } catch {
            setStatus('The optional video could not start. Return to the sprite or continue with the written guidance.');
            return;
        }
        playback?.catch(() => {
            if (active?.refs.practiceVideo === video) {
                setStatus('The optional video could not start. Return to the sprite or continue with the written guidance.');
            }
        });
    }

    function showVideoPreview() {
        if (!active?.media) return;
        if (runnerState === 'running') pausePractice(false, false, false);

        const practice = active;
        const video = practice.refs.practiceVideo;
        practice.mediaMode = 'video';
        practice.refs.spriteCanvas.hidden = true;
        video.hidden = false;
        if (videoFrame) {
            videoFrame.replaceChildren(video);
            videoTitle.textContent = `${active.media.label} demonstration video`;
            videoLayer.hidden = false;
            shell.inert = true;
        }
        updateMediaActions();
        setMediaNote('Optional video is not stage-synchronized; the activity is paused while it plays.');
        try {
            video.currentTime = 0;
        } catch {
            setStatus('The optional video is still loading. Try again when the player is ready.');
            return;
        }
        playPracticeVideo();
        setStatus('Optional video selected. The activity stage is paused until you return to the sprite.');
    }

    function toggleMediaPreview() {
        if (active?.mediaMode === 'sprite') showVideoPreview();
        else showFramePreview();
    }

    function replayPracticeMedia() {
        if (!active?.media) return;
        if (active.mediaMode === 'video') {
            const video = active.refs.practiceVideo;
            try {
                video.currentTime = 0;
            } catch {
                setStatus('The optional video is still loading. Try replaying it when the player is ready.');
                return;
            }
            playPracticeVideo();
            return;
        }

        const state = currentSpriteState();
        if (!state || state.playbackMode === 'static') return;
        active.allowMotion = true;
        const elapsed = currentElapsed();
        active.spriteStageStartedElapsed = runnerState === 'idle' ? 0 : elapsed;
        renderSpriteFrame(runnerState === 'idle' ? 0 : elapsed);
        scheduleFrame();
        setStatus(runnerState === 'running'
            ? 'Current stage animation replayed.'
            : 'Stage animation reset. Start or resume to play it.');
    }

    function buildGuidedStepControls(steps) {
        active.steps = steps;
        const stepLabel = make('span', 'runner-step-label');
        const previous = iconButton('Previous step', 'sequence-previous', 'M14.5 5.5 8 12l6.5 6.5');
        const next = iconButton('Next step', 'sequence-next', 'M9.5 5.5 16 12l-6.5 6.5');
        const nav = make('div', 'runner-step-nav');
        nav.append(previous, stepLabel, next);
        const instruction = make('p', 'runner-step-instruction');
        instruction.dataset.guidedStep = 'true';
        instruction.setAttribute('role', 'status');
        instruction.setAttribute('aria-live', 'polite');
        modeControls.append(nav);
        content.append(instruction);
        active.refs.sequenceStepLabel = stepLabel;
        active.refs.sequencePrevious = previous;
        active.refs.sequenceNext = next;
        active.refs.sequenceInstruction = instruction;
        updateGuidedStep();
    }

    function updateGuidedStep() {
        const step = active.steps[active.stepIndex];
        const stepCount = active.steps.length;
        active.refs.sequenceInstruction.textContent = step.label;
        active.refs.sequenceStepLabel.textContent = `Step ${active.stepIndex + 1} of ${stepCount}`;
        active.refs.sequencePrevious.disabled = active.stepIndex === 0;
        updateIconButton(
            active.refs.sequenceNext,
            active.stepIndex === stepCount - 1 ? 'Finish practice' : 'Next step',
            active.stepIndex === stepCount - 1 ? 'sequence-finish' : 'sequence-next',
            active.stepIndex === stepCount - 1 ? 'm5 12 4.5 4.5L19 7' : 'M9.5 5.5 16 12l-6.5 6.5',
        );
        stageTitle.textContent = step.title;
        stageCaption.textContent = step.label;
        setProgress((active.stepIndex / stepCount) * 100, true, `Step ${active.stepIndex + 1} of ${stepCount}`);
    }

    function buildGroundingControls() {
        const stepLabel = make('span', 'runner-step-label');
        const previous = iconButton('Previous sense', 'grounding-previous', 'M14.5 5.5 8 12l6.5 6.5');
        const next = iconButton('Next sense', 'grounding-next', 'M9.5 5.5 16 12l-6.5 6.5');
        const nav = make('div', 'runner-step-nav');
        nav.append(previous, stepLabel, next);
        modeControls.append(nav);
        active.refs.groundStepLabel = stepLabel;
        active.refs.groundPrevious = previous;
        active.refs.groundNext = next;
        updateGroundingStep();
    }

    function updateGroundingStep() {
        const step = groundingSteps[active.stepIndex];
        active.refs.groundStepLabel.textContent = `Step ${active.stepIndex + 1} of ${groundingSteps.length}`;
        active.refs.groundPrevious.disabled = active.stepIndex === 0;
        updateIconButton(
            active.refs.groundNext,
            active.stepIndex === groundingSteps.length - 1 ? 'Finish grounding' : 'Next sense',
            active.stepIndex === groundingSteps.length - 1 ? 'grounding-finish' : 'grounding-next',
            active.stepIndex === groundingSteps.length - 1 ? 'm5 12 4.5 4.5L19 7' : 'M9.5 5.5 16 12l-6.5 6.5',
        );
        stageTitle.textContent = `${step.count} ${step.sense}`;
        stageCaption.textContent = step.label;
        const live = content.querySelector('[data-ground-live]');
        if (live) live.textContent = `Step ${active.stepIndex + 1} of ${groundingSteps.length}: ${step.label}`;
        setProgress((active.stepIndex / groundingSteps.length) * 100, true, `Step ${active.stepIndex + 1} of ${groundingSteps.length}`);
        selectSpriteStage(`grounding-${groundingSpriteStages[active.stepIndex]}`);
    }

    function buildMuscleControls() {
        const releaseLabel = make('label', 'runner-option');
        const releaseOnly = make('input');
        releaseOnly.type = 'checkbox';
        releaseOnly.dataset.releaseOnly = 'true';
        const releaseText = make('span', '', 'Use release-only guidance (no tensing).');
        releaseLabel.append(releaseOnly, releaseText);
        runnerModeOptions?.append(releaseLabel);
        active.refs.releaseOnly = releaseOnly;
        const phaseText = make('p', 'runner-step-instruction', 'Choose Start when you are ready.');
        phaseText.dataset.musclePhase = 'true';
        phaseText.setAttribute('role', 'status');
        phaseText.setAttribute('aria-live', 'polite');
        content.append(phaseText);
        active.refs.musclePhase = phaseText;
        const stepLabel = make('span', 'runner-step-label');
        stepLabel.dataset.muscleStepLabel = 'true';
        const previous = iconButton('Previous muscle group', 'muscle-previous', 'M14.5 5.5 8 12l6.5 6.5');
        const next = iconButton('Next muscle group', 'muscle-next', 'M9.5 5.5 16 12l-6.5 6.5');
        const skip = button('Skip', 'muscle-skip', 'runner-button runner-button-secondary runner-step-skip');
        skip.dataset.requiresRunning = 'true';
        const nav = make('div', 'runner-step-nav');
        nav.append(previous, stepLabel, next, skip);
        modeControls.append(nav);
        const phaseControls = make('div', 'runner-phase-controls');
        const tense = button('Gently tense', 'muscle-tense');
        const release = button('Release', 'muscle-release');
        tense.dataset.requiresRunning = 'true';
        release.dataset.requiresRunning = 'true';
        phaseControls.append(tense, release);
        modeControls.append(phaseControls);
        active.refs.muscleStepLabel = stepLabel;
        active.refs.musclePrevious = previous;
        active.refs.muscleNext = next;
        active.refs.muscleSkip = skip;
        active.refs.muscleTense = tense;
        active.refs.muscleRelease = release;
        updateMuscleStep();
        releaseOnly.addEventListener('change', updateMuscleStep);
    }

    function updateMuscleStep() {
        const group = muscleGroups[active.stepIndex];
        active.refs.muscleStepLabel.textContent = `Group ${active.stepIndex + 1} of ${muscleGroups.length}`;
        active.refs.musclePrevious.disabled = active.stepIndex === 0;
        updateIconButton(
            active.refs.muscleNext,
            active.stepIndex === muscleGroups.length - 1 ? 'Finish muscle practice' : 'Next muscle group',
            active.stepIndex === muscleGroups.length - 1 ? 'muscle-finish' : 'muscle-next',
            active.stepIndex === muscleGroups.length - 1 ? 'm5 12 4.5 4.5L19 7' : 'M9.5 5.5 16 12l-6.5 6.5',
        );
        const releaseOnly = active.refs.releaseOnly.checked;
        active.refs.muscleTense.hidden = releaseOnly;
        active.refs.muscleTense.disabled = false;
        active.refs.musclePhase.textContent = releaseOnly
            ? `${group}: Let this area soften and release, if that feels comfortable.`
            : `${group}: If comfortable, gently tense briefly, then release. No force or breath-holding is needed.`;
        stageTitle.textContent = group;
        stageCaption.textContent = releaseOnly
            ? 'Let this area soften and release, if that feels comfortable.'
            : 'If comfortable, gently tense briefly, then release. No force or breath-holding is needed.';
        if (active.stepIndex === 0) {
            const phase = releaseOnly ? 'ready' : (active.muscleVisualPhase || 'ready');
            selectSpriteStage(phase === 'tense' ? 'muscle-hands-tense' : phase === 'release' ? 'muscle-hands-release' : 'muscle-hands-ready');
        } else {
            selectSpriteStage('muscle-other-rest');
        }
        setMediaNote(mediaNoteForStage());
        setProgress((active.stepIndex / muscleGroups.length) * 100, true, `Group ${active.stepIndex + 1} of ${muscleGroups.length}`);
    }

    function buildJournalContent() {
        const label = make('label', 'runner-field');
        label.htmlFor = 'copingJournalDraft';
        label.append(make('span', 'runner-field-label', 'Write a few words, or leave this blank.'));
        const textarea = make('textarea');
        textarea.id = 'copingJournalDraft';
        textarea.autocomplete = 'off';
        textarea.spellcheck = true;
        textarea.maxLength = 5000;
        textarea.placeholder = 'Your reflection stays in this open page only.';
        label.append(textarea);
        const note = make('p', 'runner-privacy-note', 'This text is held only in this page session. It is not saved to your Journal, sent to MAGI, or shared with a third party. Closing the practice discards it.');
        const timerLabel = make('label', 'runner-field');
        timerLabel.htmlFor = 'copingJournalTimer';
        timerLabel.append(make('span', 'runner-field-label', 'Optional session timer'));
        const select = make('select');
        select.id = 'copingJournalTimer';
        select.className = 'runner-timer-select';
        [['0', 'Off'], ['5', '5 minutes'], ['10', '10 minutes'], ['15', '15 minutes']].forEach(([value, text]) => {
            const option = make('option', '', text);
            option.value = value;
            select.append(option);
        });
        timerLabel.append(select);
        const clock = make('p', 'runner-clock', 'Timer off');
        clock.dataset.journalClock = 'true';
        clock.hidden = true;
        content.append(label, note, clock);
        runnerModeOptions?.append(timerLabel);
        active.refs.journalText = textarea;
        active.refs.journalTimerSelect = select;
        active.refs.journalClock = clock;
        select.addEventListener('change', () => {
            const minutes = Number(select.value);
            const timerMilliseconds = minutes > 0 ? minutes * 60 * 1000 : null;
            active.journalTimerMs = timerMilliseconds;
            clock.textContent = minutes > 0 ? `${minutes}:00 optional timer` : 'Timer off';
            clock.hidden = minutes <= 0;
            journalClock = timerMilliseconds;
            if (runnerState === 'running') {
                elapsedBeforeRun = currentElapsed();
                startedAt = performance.now();
                active.journalTimerStartedElapsed = elapsedBeforeRun;
            } else if (runnerState === 'paused') {
                active.journalTimerStartedElapsed = elapsedBeforeRun;
            }
            scheduleFrame();
        });
    }

    function buildReframeContent() {
        const first = make('label', 'runner-field');
        first.htmlFor = 'copingThoughtDraft';
        first.dataset.reframeField = 'thought';
        first.append(make('span', 'runner-field-label', 'A thought you would like to look at (optional)'));
        const thought = make('textarea');
        thought.id = 'copingThoughtDraft';
        thought.maxLength = 2000;
        thought.placeholder = 'You can keep this brief or skip it.';
        first.append(thought);
        const second = make('label', 'runner-field');
        second.htmlFor = 'copingAlternativeDraft';
        second.dataset.reframeField = 'alternative';
        second.append(make('span', 'runner-field-label', 'A fairer or more balanced alternative (optional)'));
        const alternative = make('textarea');
        alternative.id = 'copingAlternativeDraft';
        alternative.maxLength = 2000;
        alternative.placeholder = 'It does not have to be positive or certain.';
        second.append(alternative);
        const note = make('p', 'runner-privacy-note', 'These notes remain only in the open page. They are not analyzed, saved, or sent.');
        content.append(first, second, note);
        active.refs.thought = thought;
        active.refs.alternative = alternative;
        active.refs.reframeFields = { thought: first, alternative: second };
        active.refs.reframeStepLabel = make('span', 'runner-step-label');
        active.refs.reframePrevious = iconButton('Previous reframing step', 'reframe-previous', 'M14.5 5.5 8 12l6.5 6.5');
        active.refs.reframeNext = iconButton('Next reframing step', 'reframe-next', 'M9.5 5.5 16 12l-6.5 6.5');
        const nav = make('div', 'runner-step-nav');
        nav.append(active.refs.reframePrevious, active.refs.reframeStepLabel, active.refs.reframeNext);
        modeControls.append(nav);
        active.stepIndex = 0;
        updateReframeStep();
    }

    function updateReframeStep() {
        const step = reframeSteps[active.stepIndex];
        Object.entries(active.refs.reframeFields).forEach(([key, field]) => {
            field.hidden = key !== step.key;
        });
        active.refs.reframeStepLabel.textContent = `Step ${active.stepIndex + 1} of ${reframeSteps.length}`;
        active.refs.reframePrevious.disabled = active.stepIndex === 0;
        updateIconButton(
            active.refs.reframeNext,
            active.stepIndex === reframeSteps.length - 1 ? 'Finish reframing' : 'Next reframing step',
            active.stepIndex === reframeSteps.length - 1 ? 'reframe-finish' : 'reframe-next',
            active.stepIndex === reframeSteps.length - 1 ? 'm5 12 4.5 4.5L19 7' : 'M9.5 5.5 16 12l-6.5 6.5',
        );
        stageTitle.textContent = step.title;
        stageCaption.textContent = step.label;
        setProgress((active.stepIndex / reframeSteps.length) * 100, true, `Step ${active.stepIndex + 1} of ${reframeSteps.length}`);
        selectSpriteStage(`reframe-${step.key}`);
    }

    function buildModeContent() {
        content.replaceChildren();
        modeControls.replaceChildren();
        runnerModeOptions?.replaceChildren();
        active.refs = active.refs || {};
        active.stepIndex = 0;
        active.released = false;
        active.muscleVisualPhase = 'ready';
        active.journalTimerMs = null;
        journalClock = null;

        if (active.mode === 'breathing') {
            phaseLiveRegion = make('p', 'runner-live-phase');
            phaseLiveRegion.setAttribute('role', 'status');
            phaseLiveRegion.setAttribute('aria-live', 'polite');
            phaseLiveRegion.dataset.breathLive = 'true';
            phaseLiveRegion.textContent = 'Ready. Start when you choose.';
            const skipHold = button('Skip this hold', 'breath-skip-hold');
            skipHold.hidden = true;
            skipHold.dataset.requiresRunning = 'true';
            modeControls.append(skipHold);
            content.append(phaseLiveRegion);
            active.refs.skipHold = skipHold;
        } else if (active.mode === 'grounding') {
            const live = make('p', 'runner-live-phase');
            live.setAttribute('role', 'status');
            live.setAttribute('aria-live', 'polite');
            live.dataset.groundLive = 'true';
            content.append(live);
            buildGroundingControls();
        } else if (active.mode === 'muscle') {
            buildMuscleControls();
        } else if (active.mode === 'journal') {
            buildJournalContent();
        } else if (active.mode === 'reframe') {
            buildReframeContent();
        } else if (active.mode === 'movement') {
            const pathStatus = make('p', 'runner-live-phase', 'Ready when you are.');
            pathStatus.setAttribute('role', 'status');
            pathStatus.setAttribute('aria-live', 'polite');
            content.append(pathStatus);
            active.refs.movementStatus = pathStatus;
        } else if (['body-scan', 'observation', 'meditation', 'feet', 'water'].includes(active.mode)) {
            buildGuidedStepControls(guidedSequences[active.mode]);
        }
    }

    function openPractice(trigger) {
        if (active) closePractice(false);
        const data = trigger.dataset;
        const name = data.activityName || 'Guided practice';
        const category = data.activityKind || '';
        active = {
            name,
            category,
            instructions: data.activityInstructions || '',
            duration: Number(data.activityDuration || 0) || null,
            tutorialId: PRACTICE_TUTORIALS[data.activityTutorialId] ? data.activityTutorialId : null,
            mode: resolvePracticeMode(name, category),
            media: practiceMediaForPage(name),
            allowMotion: !reduceMotion?.matches,
            spriteStageKey: ({
                breathing: 'inhale',
                grounding: 'grounding-see',
                muscle: 'muscle-hands-ready',
                reframe: 'reframe-thought',
                journal: 'writing',
                movement: 'walking',
            })[resolvePracticeMode(name, category)] || 'resting',
            spriteStageStartedElapsed: 0,
            muscleVisualPhase: 'ready',
            refs: {},
            stepIndex: 0,
            userNotes: Object.create(null),
        };
        runnerState = 'idle';
        elapsedBeforeRun = 0;
        startedAt = 0;
        lastAnnouncedPhase = '';
        phaseCount.hidden = true;
        phaseCount.textContent = '';
        tutorialFrame.replaceChildren();
        tutorialLayer.hidden = true;
        videoFrame?.replaceChildren();
        videoLayer.hidden = true;
        shell.inert = false;
        runnerOptions.open = false;
        runnerGuide.open = false;
        tutorialButton.hidden = false;
        restoreFocus = trigger;
        savedScrollY = pageScroller ? pageScroller.scrollTop : window.scrollY;
        title.textContent = name;
        sourceInstructions.textContent = active.instructions;
        buildVisual(active.mode);
        buildModeContent();
        setState('idle', 'Ready when you are. Nothing is saved or sent from this practice.');
        dialog.hidden = false;
        syncRunnerViewport();
        setBackgroundInert(true);
        document.documentElement.classList.add('coping-practice-open');
        document.body.classList.add('coping-practice-open');
        pageScroller?.classList.add('coping-practice-open');
        startButton.focus();
    }

    function closePractice(restore = true) {
        cancelFrame();
        if (active) {
            active.mediaMode = 'stopped';
            const video = active.refs.practiceVideo;
            if (video) {
                video.pause();
                video.removeAttribute('src');
                video.load();
            }
            if (active.refs.spriteImage) active.refs.spriteImage.src = '';
        }
        tutorialFrame.replaceChildren();
        tutorialLayer.hidden = true;
        shell.inert = false;
        runnerOptions.open = false;
        runnerGuide.open = false;
        active = null;
        runnerState = 'stopped';
        dialog.hidden = true;
        setBackgroundInert(false);
        document.documentElement.classList.remove('coping-practice-open');
        document.body.classList.remove('coping-practice-open');
        pageScroller?.classList.remove('coping-practice-open');
        if (restore) {
            if (pageScroller) pageScroller.scrollTop = savedScrollY;
            else window.scrollTo(0, savedScrollY);
            if (restoreFocus?.isConnected) restoreFocus.focus();
        }
        restoreFocus = null;
        content.replaceChildren();
        modeControls.replaceChildren();
        runnerModeOptions?.replaceChildren();
        mediaActions.replaceChildren();
        mediaActions.hidden = true;
        mediaNote.textContent = '';
        mediaNote.hidden = true;
        noDemonstration.textContent = '';
        noDemonstration.hidden = true;
        shell.classList.remove('coping-runner-shell--no-media');
        visual.replaceChildren();
    }

    function startPractice(manageFocus = true) {
        if (!active || runnerState !== 'idle') return;
        if (active.mediaMode === 'video') showFramePreview();
        elapsedBeforeRun = 0;
        startedAt = performance.now();
        setState('running', 'Practice started. Pause or stop whenever you choose.');
        if (active.mode === 'movement' && active.refs.movementStatus) active.refs.movementStatus.textContent = 'Move at your own comfortable pace; the demonstration is not a distance or speed target.';
        if (active.mode === 'journal' && active.journalTimerMs) {
            journalClock = active.journalTimerMs;
            active.journalTimerStartedElapsed = 0;
        }
        if (manageFocus) pauseButton.focus();
        updateTimeline(performance.now());
        scheduleFrame();
    }

    function pausePractice(automatic = false, syncMedia = true, manageFocus = true) {
        if (!active || runnerState !== 'running') return;
        elapsedBeforeRun = currentElapsed();
        startedAt = 0;
        cancelFrame();
        const message = automatic
            ? 'Paused because this page is not visible. Resume when you are ready.'
            : 'Paused. Resume when you feel ready.';
        setState('paused', message);
        if (syncMedia && active.mediaMode === 'video') active.refs.practiceVideo?.pause();
        if (manageFocus && !automatic) resumeButton.focus();
        updateTimeline(performance.now());
    }

    function resumePractice(manageFocus = true) {
        if (!active || runnerState !== 'paused') return;
        if (active.mediaMode === 'video') showFramePreview();
        startedAt = performance.now();
        setState('running', 'Practice resumed. Pause or stop whenever you choose.');
        if (manageFocus) pauseButton.focus();
        scheduleFrame();
    }

    function restartPractice(startImmediately = false) {
        if (!active) return;
        const wasRunning = runnerState === 'running';
        cancelFrame();
        if (active.mediaMode === 'video') showFramePreview();
        elapsedBeforeRun = 0;
        startedAt = runnerState === 'running' ? performance.now() : 0;
        lastAnnouncedPhase = '';
        if (active.mode === 'grounding') {
            active.stepIndex = 0;
            updateGroundingStep();
        } else if (active.mode === 'muscle') {
            active.stepIndex = 0;
            active.released = false;
            active.muscleVisualPhase = 'ready';
            updateMuscleStep();
        } else if (active.mode === 'reframe') {
            active.stepIndex = 0;
            updateReframeStep();
        } else if (active.steps) {
            active.stepIndex = 0;
            updateGuidedStep();
        }
        if (active.mode === 'breathing') {
            setProgress(0, true, 'Cycle 1');
            selectSpriteStage('inhale', 0);
        } else if (['journal', 'movement'].includes(active.mode)) {
            setProgress(0, false);
        }
        if (active.mode === 'breathing') {
            const guidance = practiceGuidanceFor(active.name);
            stageTitle.textContent = guidance.title;
            stageCaption.textContent = guidance.caption;
            phaseCount.hidden = true;
            phaseCount.textContent = '';
            phaseLiveRegion.textContent = 'Ready. The first phase will begin when you choose Start.';
        }
        active.spriteStageStartedElapsed = 0;
        renderSpriteFrame(0);
        if (active.mode === 'journal' && journalClock !== null) {
            journalClock = active.journalTimerMs;
            active.refs.journalClock.textContent = `${Math.round(journalClock / 60000)}:00 optional timer`;
            active.journalTimerStartedElapsed = 0;
        }
        setState('idle', ['journal', 'reframe'].includes(active.mode)
            ? 'Restarted. Your on-page writing is still here; nothing has been saved or sent.'
            : 'Restarted. Nothing has been saved or sent.');
        if (wasRunning || startImmediately) startPractice();
        else startButton.focus();
    }

    function finishPractice() {
        if (!active || !['running', 'paused'].includes(runnerState)) return;
        if (runnerState === 'running') elapsedBeforeRun = currentElapsed();
        cancelFrame();
        setState('completed', ['journal', 'reframe'].includes(active.mode)
            ? 'Finished for now. Your notes remain only on this page and will be discarded when it closes.'
            : 'Finished for now. Nothing was saved or sent.');
        if (active.mediaMode === 'video') active.refs.practiceVideo?.pause();
        startButton.focus();
        if (active.mode === 'breathing') {
            phaseLiveRegion.textContent = 'Practice finished when you choose.';
            phaseCount.hidden = true;
        }
        stageTitle.textContent = 'Practice complete';
        stageCaption.textContent = 'You can restart, or close the practice whenever you are ready.';
        if (['grounding', 'muscle', 'reframe'].includes(active.mode) || active.steps) {
            setProgress(100, true, 'Complete');
        }
    }

    function applyBreathing(elapsedMs) {
        const currentPhase = breathingPhaseAt(elapsedMs, active.phases);
        const { phase, index, remainingSeconds } = currentPhase;
        stageTitle.textContent = phase.label;
        phaseCount.textContent = `${remainingSeconds} ${remainingSeconds === 1 ? 'second' : 'seconds'}`;
        phaseCount.hidden = false;
        stageCaption.textContent = phase.kind === 'hold' || phase.kind === 'rest'
            ? 'This pause is optional. Skip it and breathe normally whenever you prefer.'
            : 'Keep the breath gentle; stop if uncomfortable.';
        const phaseKey = `${index}:${phase.label}`;
        if (phaseKey !== lastAnnouncedPhase) {
            lastAnnouncedPhase = phaseKey;
            phaseLiveRegion.textContent = `Current phase: ${phase.label.toLocaleLowerCase()}. ${phase.kind === 'hold' || phase.kind === 'rest' ? 'You can skip this phase and breathe normally.' : 'Keep the breath gentle; stop if uncomfortable.'}`;
        }
        setProgress(currentPhase.cycleFraction * 100, true, `Cycle ${Math.floor(elapsedMs / (active.phases.reduce((sum, item) => sum + item.seconds * 1000, 0))) + 1}`);
        selectSpriteStage(phase.kind, elapsedMs);
        if (active.refs.skipHold) active.refs.skipHold.hidden = phase.kind !== 'hold';
    }

    function updateTimeline(now) {
        if (!active || runnerState !== 'running') return;
        const elapsed = currentElapsed(now);
        renderSpriteFrame(elapsed);
        if (active.mode === 'breathing') applyBreathing(elapsed);
        if (active.mode === 'journal' && journalClock !== null) {
            const timerElapsed = Math.max(0, elapsed - (active.journalTimerStartedElapsed || 0));
            const remaining = Math.max(0, journalClock - timerElapsed);
            const totalSeconds = Math.ceil(remaining / 1000);
            const display = `${Math.floor(totalSeconds / 60)}:${String(totalSeconds % 60).padStart(2, '0')} optional timer`;
            if (active.refs.journalClock.textContent !== display) active.refs.journalClock.textContent = display;
            if (remaining <= 0) {
                elapsedBeforeRun = elapsed;
                cancelFrame();
                setState('paused', 'Optional timer ended. Finish now, restart it, or continue when you choose.');
                return;
            }
        }
    }

    function scheduleFrame() {
        const spriteState = currentSpriteState();
        const spriteElapsed = currentElapsed() - (active?.spriteStageStartedElapsed || 0);
        const spriteDuration = spriteState
            ? (spriteState.endFrame - spriteState.startFrame + 1) * 1000 / spriteState.sourceFrameRate
            : 0;
        const needsFrame = active && (
            active.mode === 'breathing'
            || (active.mode === 'journal' && journalClock !== null)
            || (active.mediaMode === 'sprite'
                && (!reduceMotion?.matches || active.allowMotion)
                && (spriteState?.playbackMode === 'loop'
                    || (spriteState?.playbackMode === 'once' && spriteElapsed < spriteDuration)))
        );
        if (runnerState === 'running' && needsFrame && rafId === null) {
            rafId = window.requestAnimationFrame((now) => {
                rafId = null;
                updateTimeline(now);
                scheduleFrame();
            });
        }
    }

    function activateAction(action) {
        if (!active) return;
        if (action === 'sequence-previous' && active.stepIndex > 0) {
            active.stepIndex -= 1;
            updateGuidedStep();
        } else if (action === 'sequence-next' && active.stepIndex < active.steps.length - 1) {
            active.stepIndex += 1;
            updateGuidedStep();
        } else if (action === 'sequence-finish') {
            finishPractice();
        } else if (action === 'grounding-previous' && active.stepIndex > 0) {
            active.stepIndex -= 1;
            updateGroundingStep();
        } else if (action === 'grounding-next' && active.stepIndex < groundingSteps.length - 1) {
            active.stepIndex += 1;
            updateGroundingStep();
        } else if (action === 'grounding-finish') {
            finishPractice();
        } else if (action === 'reframe-previous' && active.stepIndex > 0) {
            active.stepIndex -= 1;
            updateReframeStep();
        } else if (action === 'reframe-next' && active.stepIndex < reframeSteps.length - 1) {
            active.stepIndex += 1;
            updateReframeStep();
        } else if (action === 'reframe-finish') {
            finishPractice();
        } else if (action === 'muscle-previous' && active.stepIndex > 0) {
            active.stepIndex -= 1;
            active.muscleVisualPhase = 'ready';
            updateMuscleStep();
        } else if (['muscle-next', 'muscle-skip'].includes(action) && active.stepIndex < muscleGroups.length - 1) {
            active.stepIndex += 1;
            active.muscleVisualPhase = 'ready';
            updateMuscleStep();
        } else if (action === 'muscle-finish') {
            finishPractice();
        } else if (action === 'muscle-tense') {
            active.muscleVisualPhase = 'tense';
            if (active.stepIndex === 0) selectSpriteStage('muscle-hands-tense');
            active.refs.musclePhase.textContent = `${muscleGroups[active.stepIndex]}: Release whenever you are ready. Keep the tension gentle and skip it if uncomfortable.`;
            stageCaption.textContent = 'Release whenever you are ready. Keep the tension gentle, or skip it if uncomfortable.';
            active.refs.muscleTense.disabled = true;
        } else if (action === 'muscle-release') {
            active.released = true;
            active.muscleVisualPhase = 'release';
            if (active.stepIndex === 0) selectSpriteStage('muscle-hands-release');
            active.refs.musclePhase.textContent = `${muscleGroups[active.stepIndex]}: Released. Move on whenever you are ready.`;
            stageCaption.textContent = 'Released. Move on whenever you are ready.';
            active.refs.muscleTense.disabled = false;
        } else if (action === 'breath-skip-hold') {
            if (runnerState !== 'running') return;
            const now = performance.now();
            const elapsed = currentElapsed(now);
            const currentPhase = breathingPhaseAt(elapsed, active.phases);
            if (currentPhase.phase.kind !== 'hold' && currentPhase.phase.kind !== 'rest') return;
            const phaseOffset = active.phases.slice(0, currentPhase.index).reduce((sum, item) => sum + item.seconds * 1000, 0);
            const currentCyclePosition = elapsed % active.phases.reduce((sum, item) => sum + item.seconds * 1000, 0);
            const target = phaseOffset + currentPhase.phase.seconds * 1000;
            const adjustment = Math.max(0, target - currentCyclePosition);
            elapsedBeforeRun += adjustment;
            startedAt = now;
            updateTimeline(now);
        } else if (action === 'media-toggle') {
            toggleMediaPreview();
        } else if (action === 'media-replay') {
            replayPracticeMedia();
        }
    }

    function openTutorial() {
        if (runnerState === 'running') {
            pausePractice();
            setStatus('Practice paused while the tutorial is open. Resume when you return.');
        }

        tutorialSteps = [
            { label: 'Get comfortable', text: 'Choose a comfortable position and keep the activity optional.' },
            { label: stageTitle.textContent || 'Current step', text: stageCaption.textContent || active.instructions || 'Move at your own pace.' },
            { label: 'Safety', text: 'Pause or stop at any time. Skip any step that feels uncomfortable.' },
        ];
        tutorialStepIndex = 0;

        tutorialFrame.replaceChildren();
        if (active?.tutorialId) {
            const tutorial = PRACTICE_TUTORIALS[active.tutorialId];
            const embedUrl = tutorialEmbedUrl(active.tutorialId);
            if (tutorial && embedUrl) {
                const frame = make('iframe');
                frame.src = embedUrl;
                frame.title = `${tutorial.title} by ${tutorial.source} on YouTube`;
                frame.loading = 'eager';
                frame.referrerPolicy = 'strict-origin-when-cross-origin';
                frame.allow = 'encrypted-media; picture-in-picture';
                frame.allowFullscreen = true;
                tutorialFrame.replaceChildren(frame);
                tutorialTitle.textContent = tutorial.title;
                tutorialCredit.textContent = `Source: ${tutorial.source}. Use the written guide if instructions differ.`;
            } else {
                tutorialTitle.textContent = `${active.name} tutorial`;
                tutorialCredit.textContent = 'Use the written guide below; no external tutorial is available for this activity.';
            }
        } else {
            tutorialTitle.textContent = `${active.name} tutorial`;
            tutorialCredit.textContent = 'This tutorial summarizes the existing reviewed guidance for this activity.';
        }

        renderTutorialStep();
        tutorialLayer.hidden = false;
        shell.inert = true;
        tutorialBack.focus();
    }

    function renderTutorialStep() {
        if (!tutorialSteps.length) return;
        tutorialStepIndex = Math.max(0, Math.min(tutorialSteps.length - 1, tutorialStepIndex));
        const step = tutorialSteps[tutorialStepIndex];
        tutorialStepLabel.textContent = `Step ${tutorialStepIndex + 1} of ${tutorialSteps.length}`;
        tutorialStepText.textContent = step.text;
        tutorialProgress.replaceChildren();
        tutorialSteps.forEach((_, index) => {
            const dot = make('span', index === tutorialStepIndex ? 'is-active' : '');
            tutorialProgress.append(dot);
        });
        tutorialPrev.disabled = tutorialStepIndex === 0;
        tutorialNext.textContent = tutorialStepIndex === tutorialSteps.length - 1 ? 'Done' : 'Next';
    }

    function closeTutorial() {
        tutorialFrame.replaceChildren();
        tutorialLayer.hidden = true;
        shell.inert = false;
        if (active && !tutorialButton.hidden) tutorialButton.focus();
    }

    tutorialPrev?.addEventListener('click', () => {
        if (tutorialStepIndex > 0) {
            tutorialStepIndex -= 1;
            renderTutorialStep();
        }
    });
    tutorialNext?.addEventListener('click', () => {
        if (tutorialStepIndex < tutorialSteps.length - 1) {
            tutorialStepIndex += 1;
            renderTutorialStep();
        } else {
            closeTutorial();
        }
    });
    tutorialVideos?.addEventListener('click', () => {
        closeTutorial();
        const videoTab = document.querySelector('[data-coping-tab="videos"]');
        videoTab?.click();
        const topic = /breath/i.test(active?.name || '')
            ? 'Breathing exercises'
            : /muscle/i.test(active?.name || '')
                ? 'Progressive muscle relaxation'
                : /reframe/i.test(active?.name || '')
                    ? 'Cognitive reframing'
                    : /ground/i.test(active?.name || '')
                        ? 'Grounding techniques'
                        : /journal/i.test(active?.name || '')
                            ? 'Reflective journaling'
                            : /walk|activity/i.test(active?.name || '')
                                ? 'Gentle movement'
                                : 'Mindfulness';
        window.setTimeout(() => {
            const topicButton = [...document.querySelectorAll('[data-video-topic]')]
                .find((button) => button.dataset.videoTopic === topic);
            topicButton?.click();
        }, 0);
    });

    document.addEventListener('click', (event) => {
        const launch = event.target.closest?.('[data-activity-launch], [data-practice-launch]');
        if (!launch) return;
        event.preventDefault();
        openPractice(launch);
    });

    document.addEventListener('keydown', (event) => {
        if (!['Enter', ' '].includes(event.key)) return;
        const card = event.target.closest?.('[data-activity-card][role="button"]');
        if (!card || event.target.closest('button, a, input, select, textarea')) return;
        event.preventDefault();
        openPractice(card);
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === tutorialLayer && !tutorialLayer.hidden) {
            closeTutorial();
            return;
        }
        if (event.target === videoLayer && !videoLayer.hidden) {
            showFramePreview();
            return;
        }
        if (event.target.closest?.('[data-runner-tutorial-back]')) {
            closeTutorial();
            return;
        }
        if (event.target.closest?.('[data-runner-video-close]')) {
            showFramePreview();
            return;
        }
        if (event.target.closest?.('[data-runner-tutorial]')) {
            openTutorial();
            return;
        }
        if (event.target === dialog) {
            closePractice();
            return;
        }
        if (event.target.closest?.('[data-runner-stop]')) {
            closePractice();
            return;
        }
        const action = event.target.closest?.('[data-runner-action]')?.dataset.runnerAction;
        if (action) activateAction(action);
    });

    dialog.addEventListener('click', (event) => {
        if (!active) return;
        if (event.target.closest?.('[data-runner-start]')) {
            if (runnerState === 'completed') restartPractice(true);
            else startPractice();
        } else if (event.target.closest?.('[data-runner-pause]')) pausePractice();
        else if (event.target.closest?.('[data-runner-resume]')) resumePractice();
    });

    dialog.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            event.preventDefault();
            if (!tutorialLayer.hidden) closeTutorial();
            else if (!videoLayer.hidden) showFramePreview();
            else if (runnerOptions.open) runnerOptions.open = false;
            else if (runnerGuide.open) runnerGuide.open = false;
            else closePractice();
            return;
        }
        if (event.key !== 'Tab') return;
        const focusRoot = !tutorialLayer.hidden
            ? tutorialLayer
            : !videoLayer.hidden
                ? videoLayer
                : dialog;
        const focusable = [...focusRoot.querySelectorAll('a[href],button:not([disabled]):not([hidden]),textarea:not([disabled]),select:not([disabled]),input:not([disabled]),summary,video[controls],[tabindex]:not([tabindex="-1"]),iframe')]
            .filter((element) => !element.hidden && element.getClientRects().length > 0);
        if (!focusable.length) {
            event.preventDefault();
            (tutorialLayer.hidden ? panel : tutorialLayer).focus();
            return;
        }
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && (document.activeElement === first || !focusRoot.contains(document.activeElement))) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && (document.activeElement === last || !focusRoot.contains(document.activeElement))) {
            event.preventDefault();
            first.focus();
        }
    });

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) return;
        if (active?.mediaMode === 'video') active.refs.practiceVideo?.pause();
        pausePractice(true);
    });

    reduceMotion?.addEventListener?.('change', (event) => {
        if (!active) return;
        active.allowMotion = !event.matches;
        renderSpriteFrame(currentElapsed());
        scheduleFrame();
    });
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initCopingRunner, { once: true });
    else initCopingRunner();
}

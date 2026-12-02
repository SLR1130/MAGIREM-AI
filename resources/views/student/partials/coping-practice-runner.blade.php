<div id="copingPracticeRunner" class="coping-runner-backdrop" role="dialog" aria-modal="true" aria-labelledby="copingRunnerTitle" aria-describedby="copingRunnerSafety" hidden>
    <section class="coping-runner-shell" tabindex="-1">
        <header class="runner-topbar">
            <button type="button" class="runner-icon-button" data-runner-stop aria-label="Stop practice and return to activities" title="Stop practice and return to activities">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="m15 18-6-6 6-6M9 12h11" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>
            <h1 id="copingRunnerTitle" data-runner-title>Guided practice</h1>
            <details class="runner-disclosure runner-options" data-runner-options>
                <summary class="runner-icon-button" aria-label="Activity options">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M4 7h9m4 0h3M4 17h3m4 0h9M13 5v4M9 15v4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                    </svg>
                    <span class="runner-visually-hidden">Activity options</span>
                </summary>
                <div class="runner-disclosure-panel" data-runner-options-content>
                    <p class="runner-option-note">Sprites follow supported activity steps. Still illustrations are used where the supplied frames do not show a matching movement. Optional videos never pace the practice.</p>
                    <div data-runner-mode-options></div>
                </div>
            </details>
        </header>

        <div class="runner-progress-wrap" data-runner-progress-wrap hidden>
            <div class="runner-progress-heading">
                <span data-runner-progress-label></span>
                <span class="runner-phase-count" data-runner-phase-count aria-hidden="true" hidden></span>
            </div>
            <div class="runner-progress-track" data-runner-progress-track role="progressbar" aria-label="Practice progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                <span data-runner-progress></span>
            </div>
        </div>

        <div class="runner-layout">
            <section class="coping-runner-stage" data-runner-stage data-mode="generic" aria-labelledby="runnerStageTitle">
                <div class="runner-visual" data-runner-visual></div>
                <div class="runner-stage-copy">
                    <div class="runner-stage-heading">
                        <div class="runner-stage-text">
                            <h2 id="runnerStageTitle" data-runner-stage-title>Move at your own pace</h2>
                            <p id="runnerStageCaption" data-runner-stage-caption>A quiet space for this activity.</p>
                        </div>
                    </div>
                    <p class="runner-no-demonstration" data-runner-no-demonstration hidden></p>
                    <p class="runner-media-note" id="runnerMediaNote" data-runner-media-note hidden></p>
                </div>
            </section>

            <section class="coping-runner-panel" tabindex="-1" aria-label="Practice guidance and controls">
                <div class="runner-panel-content">
                    <h2 class="runner-panel-title" data-runner-panel-title>Current stage</h2>
                    <p class="runner-panel-caption" data-runner-panel-caption></p>
                    <div class="runner-mode-controls" data-runner-mode-controls></div>
                    <p class="runner-safety" id="copingRunnerSafety">You can pause or stop at any time. Choose only what feels comfortable.</p>
                    <p class="runner-status runner-visually-hidden" data-runner-status role="status" aria-live="polite">Ready when you are. Nothing is saved or sent from this practice.</p>
                    <div class="runner-mode-content" data-runner-content></div>
                </div>
            </section>

            <section class="runner-video-layer" data-runner-video-layer aria-labelledby="runnerVideoTitle" hidden>
                <header class="runner-video-header">
                    <span class="runner-sheet-drag" aria-hidden="true"></span>
                    <h2 id="runnerVideoTitle" data-runner-video-title>Demonstration video</h2>
                    <button type="button" class="runner-icon-button" data-runner-video-close aria-label="Close video">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m7 7 10 10M17 7 7 17" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    </button>
                </header>
                <div class="runner-video-frame" data-runner-video-frame></div>
                <p class="runner-video-caption" data-runner-video-caption>The supplied demonstration opens only when selected.</p>
            </section>
        </div>

        <footer class="runner-controls" role="group" aria-label="Practice controls">
                <div class="runner-primary-controls">
                    <div class="runner-state-controls">
                        <button type="button" class="runner-button runner-button-primary" data-runner-start>
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M8.5 5.75v12.5L19 12 8.5 5.75Z" fill="currentColor"/></svg>
                            <span>Start practice</span>
                        </button>
                        <button type="button" class="runner-button runner-button-primary" data-runner-pause hidden>
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M8 6v12m8-12v12" stroke="currentColor" stroke-width="2.3" stroke-linecap="round"/></svg>
                            <span>Pause</span>
                        </button>
                        <button type="button" class="runner-button runner-button-primary" data-runner-resume hidden>
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M8.5 5.75v12.5L19 12 8.5 5.75Z" fill="currentColor"/></svg>
                            <span>Resume</span>
                        </button>
                    </div>
                    <button type="button" class="runner-button runner-button-stop" data-runner-stop hidden aria-label="Stop practice and return to activities">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 7h10v10H7z" fill="currentColor"/></svg>
                        <span>Stop</span>
                    </button>
                </div>
                <div class="runner-support-controls" role="group" aria-label="Optional practice resources and demonstration controls">
                    <div class="runner-media-actions" data-runner-media-actions role="group" aria-label="Demonstration controls" hidden></div>
                    <details class="runner-disclosure runner-guide" data-runner-guide>
                        <summary aria-label="Read full guidance" title="Read full guidance">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M5 4.75h9.5A3.5 3.5 0 0 1 18 8.25v11H8.5A3.5 3.5 0 0 0 5 22V4.75Zm0 0A3.5 3.5 0 0 0 1.5 8.25v11H8A3.5 3.5 0 0 1 11.5 22" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" transform="translate(2 0)"/>
                            </svg>
                            <span>Guide</span>
                        </summary>
                        <div class="runner-guide-copy">
                            <p data-runner-source-instructions></p>
                            <p class="runner-guide-safety">You can skip any step or stop if something feels uncomfortable.</p>
                        </div>
                    </details>
                    <button type="button" class="runner-button runner-button-secondary runner-tutorial-button" data-runner-tutorial hidden>
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5.75h16v12.5H4zM10 9v6l5-3-5-3Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
                        <span>Watch tutorial</span>
                    </button>
                </div>
        </footer>
    </section>

    <section class="runner-tutorial-layer" data-runner-tutorial-layer aria-labelledby="runnerTutorialTitle" hidden>
        <header class="runner-tutorial-header">
            <span class="runner-sheet-drag" aria-hidden="true"></span>
            <h2 id="runnerTutorialTitle" data-runner-tutorial-title>Activity tutorial</h2>
            <button type="button" class="runner-icon-button" data-runner-tutorial-back aria-label="Close tutorial">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m7 7 10 10M17 7 7 17" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            </button>
        </header>
        <div class="runner-tutorial-progress" data-runner-tutorial-progress aria-label="Tutorial step"></div>
        <div class="runner-tutorial-frame" data-runner-tutorial-frame></div>
        <div class="runner-tutorial-step" data-runner-tutorial-step>
            <span data-runner-tutorial-step-label>Step 1</span>
            <p data-runner-tutorial-step-text></p>
        </div>
        <p class="runner-tutorial-credit" data-runner-tutorial-credit></p>
        <div class="runner-tutorial-actions">
            <button type="button" class="runner-button runner-button-secondary" data-runner-tutorial-videos>Related videos</button>
            <button type="button" class="runner-button runner-button-secondary" data-runner-tutorial-prev>Back</button>
            <button type="button" class="runner-button runner-button-primary" data-runner-tutorial-next>Next</button>
        </div>
    </section>
</div>

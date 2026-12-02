<style>
    .notes-page,.notes-page *{box-sizing:border-box}
    .notes-page .sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
    .notes-page{--notes-ink:#103f32;--notes-muted:#657c71;--notes-line:#dbe7df;max-width:1120px;margin:0 auto;padding:24px 0 100px;color:var(--notes-ink)}
    .notes-page a{color:#17634d;text-decoration:none}.notes-page a:hover{text-decoration:underline}
    .notes-header{display:flex;justify-content:space-between;align-items:end;gap:16px;margin-bottom:24px}
    .notes-header h1{margin:0;font-size:clamp(1.8rem,4vw,2.5rem);letter-spacing:-.04em}.notes-subtitle{display:block;margin:6px 0 0;color:var(--notes-muted);font-size:.9rem}
    .notes-link{font-size:.85rem;font-weight:700}.notes-layout{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:18px;align-items:start}
    .notes-panel,.notes-card{min-width:0;border:1px solid var(--notes-line);border-radius:16px;background:#fff;padding:20px}
    .notes-panel h2,.notes-list-header h2{font-size:1.05rem;margin:0}.notes-panel label,.notes-search label{display:block;font-size:.8rem;font-weight:700;margin:16px 0 6px}
    .notes-input,.notes-textarea{width:100%;padding:11px 12px;border:1px solid #cbded3;border-radius:10px;background:#fff;color:var(--notes-ink);font:inherit}
    .notes-textarea{min-height:220px;resize:vertical;line-height:1.55}.notes-input:focus-visible,.notes-textarea:focus-visible,.notes-page button:focus-visible,.notes-page a:focus-visible,.notes-page summary:focus-visible{outline:3px solid #d5b44e;outline-offset:2px}
    .notes-actions{display:flex;align-items:center;flex-wrap:wrap;gap:12px;margin-top:15px}.notes-button{display:inline-flex;align-items:center;justify-content:center;min-height:42px;padding:9px 16px;border:0;border-radius:10px;background:#103f32;color:#fff;font:inherit;font-size:.85rem;font-weight:700;cursor:pointer}
    .notes-button--secondary{border:1px solid var(--notes-line);background:#fff;color:var(--notes-ink)}.notes-button--danger{background:#9c3935}.notes-list-header{display:flex;justify-content:space-between;align-items:center;gap:12px}
    .notes-list{display:grid;gap:12px;margin-top:16px}.notes-card h3{margin:0 0 5px;font-size:1rem;overflow-wrap:anywhere}.notes-card time{font-size:.75rem;color:var(--notes-muted)}
    .notes-card p{white-space:pre-wrap;overflow-wrap:anywhere;line-height:1.55;margin:12px 0;color:#38584b;font-size:.9rem}.notes-card details{font-size:.8rem;color:var(--notes-muted)}.notes-card summary{cursor:pointer;color:#a33f38;font-weight:700}.notes-card details p{margin:8px 0}
    .notes-message{padding:12px 14px;margin-bottom:16px;border:1px solid #cde5d5;border-radius:10px;background:#eef8f0;font-size:.85rem}.notes-error{border-color:#f0c8c4;background:#fff5f3;color:#963c35}
    .notes-empty{padding:28px 18px;border:1px dashed #cbded3;border-radius:14px;color:var(--notes-muted);font-size:.9rem;text-align:center}.notes-pagination{display:flex;gap:16px;margin-top:16px;font-size:.85rem}.notes-previous{max-width:760px}.notes-previous .notes-card{margin-top:12px}
    @media(max-width:700px){.notes-page{padding:14px 0 90px}.notes-header{align-items:start;flex-direction:column}.notes-layout{grid-template-columns:1fr}.notes-panel,.notes-card{padding:16px}.notes-textarea{min-height:170px}}
</style>

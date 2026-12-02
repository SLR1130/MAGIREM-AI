import * as Dialog from '@radix-ui/react-dialog';
import { useRef, type RefObject } from 'react';
import { LoaderCircle, Trash2, X } from 'lucide-react';
import '../css/community-remove-dialog.css';

type RemovePostDialogProps = {
    open: boolean;
    busy: boolean;
    error: string | null;
    returnFocusRef?: RefObject<HTMLButtonElement | null>;
    onOpenChange: (open: boolean) => void;
    onConfirm: () => void;
};

export default function RemovePostDialog({ open, busy, error, returnFocusRef, onOpenChange, onConfirm }: RemovePostDialogProps) {
    const cancelRef = useRef<HTMLButtonElement>(null);
    return <Dialog.Root open={open} onOpenChange={next => { if (!busy) onOpenChange(next); }}>
        <Dialog.Portal>
            <Dialog.Overlay className="community-remove-overlay" />
            <Dialog.Content className="community-remove-dialog" onOpenAutoFocus={event => { event.preventDefault(); cancelRef.current?.focus(); }} onCloseAutoFocus={event => { if (returnFocusRef?.current) { event.preventDefault(); returnFocusRef.current.focus(); } }} onEscapeKeyDown={event => { if (busy) event.preventDefault(); }} onPointerDownOutside={event => { if (busy) event.preventDefault(); }}>
                <div className="community-remove-heading">
                    <span className="community-remove-icon" aria-hidden="true"><Trash2 size={22} /></span>
                    <Dialog.Close asChild><button type="button" className="community-remove-close" aria-label="Close" disabled={busy}><X size={18} /></button></Dialog.Close>
                </div>
                <Dialog.Title className="community-remove-title">Remove this post?</Dialog.Title>
                <Dialog.Description className="community-remove-description">Your post will be removed from Community Circle. This action cannot be undone.</Dialog.Description>
                {error && <p className="community-remove-error" role="alert">{error}</p>}
                <div className="community-remove-actions">
                    <Dialog.Close asChild><button ref={cancelRef} type="button" className="community-remove-cancel" disabled={busy}>Cancel</button></Dialog.Close>
                    <button type="button" className="community-remove-confirm" disabled={busy} onClick={onConfirm}>{busy && <LoaderCircle className="community-remove-spinner" size={16} aria-hidden="true" />}{busy ? 'Removing…' : 'Remove post'}</button>
                </div>
            </Dialog.Content>
        </Dialog.Portal>
    </Dialog.Root>;
}

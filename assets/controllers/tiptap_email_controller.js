import { Controller } from '@hotwired/stimulus';
import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import Link from '@tiptap/extension-link';

export default class extends Controller {
  static targets = ['editor', 'input', 'button', 'modal', 'inputUrl', 'inputText', 'inputBlank'];

  connect() {

    // Initialize the editor
    this.editor = new Editor({
      element: this.editorTarget,
      extensions: [
        StarterKit,
        Link.configure({
          openOnClick: false,
        }).extend({
          inclusive: false,
        }),
      ],
      content: this.inputTarget.value, // Load existing HTML content from hidden input
      onUpdate: ({ editor }) => {
        // Whenever content changes, update the hidden input
        this.inputTarget.value = editor.getHTML();
      },
      onTransaction: () => {
        // Runs every time the cursor moves or content changes
        this.updateButtonStates();
      },
    });

    this.updateButtonStates();
  }

  // methods called by toolbar buttons

  undo(){
    this.editor.chain().focus().undo().run();
  }

  redo(){
    this.editor.chain().focus().redo().run();
  }

  toggleBold() {
    this.editor.chain().focus().toggleBold().run();
  }

  toggleItalic() {
    this.editor.chain().focus().toggleItalic().run();
  }

  toggleUnderline() {
    this.editor.chain().focus().toggleUnderline().run();
  }

  toggleStrike() {
    this.editor.chain().focus().toggleStrike().run();
  }

  toggleBulletList() {
    this.editor.chain().focus().toggleBulletList().run();
  }

  toggleOrderedList() {
    this.editor.chain().focus().toggleOrderedList().run();
  }

  toggleCodeBlock() {
    this.editor.chain().focus().toggleCodeBlock().run();
  }

  toggleCode() {
    this.editor.chain().focus().toggleCode().run();
  }

  insertPlaceholder(event) {
    event.preventDefault();
    const placeholder = event.params.placeholder;
    if (!placeholder) return;
    this.editor
      .chain()
      .focus()
      .insertContent(placeholder)
      .run();
  }

  toggleLink() {
    const previousUrl = this.editor.getAttributes('link').href;
    const url = window.prompt('URL', previousUrl);

    // cancelled
    if (url === null) {
      return;
    }

    // empty
    if (url === '') {
      this.editor.chain().focus().extendMarkRange('link').unsetLink().run();
      return;
    }

    this.editor.chain().focus().extendMarkRange('link').setLink({ href: url }).run();
  }

  handleModalEnter(event) {
    event.preventDefault(); 
    this.applyLink(event);
  }

  openLinkModal() {
    const { href, target } = this.editor.getAttributes('link');
    const selectedText = this.getSelectionText();
    this.savedSelection = this.editor.state.selection;

    // Fill with current selection/link data
    this.inputUrlTarget.value = href || '';
    this.inputTextTarget.value = selectedText || href || '';
    this.inputBlankTarget.checked = target === '_blank';

    // Bootstrap 3 vs 5 compatible way to open modal
    if (window.bootstrap && window.bootstrap.Modal) {
      let modalInstance = window.bootstrap.Modal.getInstance(this.modalTarget);
      if (!modalInstance) {
          modalInstance = new window.bootstrap.Modal(this.modalTarget);
      }
      modalInstance.show();
    } else if (typeof jQuery !== 'undefined' && typeof jQuery.fn.modal !== 'undefined') {
      jQuery(this.modalTarget).modal('show');
    }
  }

  // Insert link in the Tiptap editor
  applyLink(event) {
    event.preventDefault();
    const url = this.inputUrlTarget.value;
    const text = this.inputTextTarget.value || url;
    const openInNewWindow = this.inputBlankTarget.checked;

    this.editor.commands.focus();

    if (this.savedSelection) {
      this.editor.commands.setTextSelection({
        from: this.savedSelection.from,
        to: this.savedSelection.to
      });
    }

    if (!url) {
      this.editor.chain().focus().extendMarkRange('link').unsetLink().run();
    } else {
      const attrs = openInNewWindow ? { href: url, target: '_blank' } : { href: url };

      this.editor
        .chain()
        .focus()
        .extendMarkRange('link')
        .insertContent({
          type: 'text',
          text: text,
          marks: [
            {
              type: 'link',
              attrs: attrs,
            },
          ],
        })
        .run();
    }

    this.closeModal();
  }

  closeModal() {
    if (window.bootstrap && window.bootstrap.Modal) {
      const modalInstance = window.bootstrap.Modal.getInstance(this.modalTarget);
      if (modalInstance) modalInstance.hide();
    } else if (typeof jQuery !== 'undefined') {
      jQuery(this.modalTarget).modal('hide');
    }
  }

  getSelectionText() {
      const { from, to } = this.editor.state.selection;
      return this.editor.state.doc.textBetween(from, to, ' ');
  }

  /**
   *
   */
  disconnect() {
    this.editor.destroy();
  }

  updateButtonStates() {
    this.buttonTargets.forEach(button => {
      const type = button.dataset.format; // e.g., "bold"

      switch (type) {
        case 'bold':
          const isBold = this.editor.isActive('bold');
          button.classList.toggle('btn-primary', isBold);
          break;
        case 'italic':
          const isItalic = this.editor.isActive('italic');
          button.classList.toggle('btn-primary', isItalic);
          break;
        case 'underline':
          const isUnderline = this.editor.isActive('underline');
          button.classList.toggle('btn-primary', isUnderline);
          break;
        case 'strike':
          const isStrike = this.editor.isActive('strike');
          button.classList.toggle('btn-primary', isStrike);
          break;
        case 'bulletList':
          const isBulletList = this.editor.isActive('bulletList');
          button.classList.toggle('btn-primary', isBulletList);
          break;
        case 'orderedList':
          const isOrderedList = this.editor.isActive('orderedList');
          button.classList.toggle('btn-primary', isOrderedList);
          break;
        case 'link':
          const isLink = this.editor.isActive('link');
          button.classList.toggle('btn-primary', isLink);
          break;
        case 'undo':
          const canUndo = this.editor.can().undo();
          button.disabled = !canUndo;
          button.classList.toggle('disabled', !canUndo);
          break;
        case 'redo':
          const canRedo = this.editor.can().redo();
          button.disabled = !canRedo;
          button.classList.toggle('disabled', !canRedo);
          break;
        default:
          break;
      }
    });
  }
}

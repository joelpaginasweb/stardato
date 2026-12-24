class StardatoPad extends HTMLElement {
    static get observedAttributes() {
        return ['label'];
    }

    constructor() {
        super();
        this.attachShadow({ mode: 'open' });
        this._clicks = 0;
        this._note = 'Escribe aquí (estado interno aislado)...';
        this._built = false;
        this._abort = null;
        this._labelEl = null;
        this._countEl = null;
        this._inputEl = null;

        this._onClick = () => {
            this._clicks += 1;
            if (this._countEl) {
                this._countEl.textContent = String(this._clicks);
            }
            this._emitPadChange();
        };

        this._onInput = (e) => {
            this._note = e.target.value;
        };

        this._onKeydown = (e) => {
            if (e.key === 'Enter') {
                this._emitPadChange();
            }
        };
    }

    connectedCallback() {
        // Fase 4 bridge: optional hydration JSON (<script type="application/json">)
        // referenced via data-props; label/note seed the initial state.
        const hydrated = window.StardatoProps?.read(this);
        if (hydrated) {
            if (typeof hydrated.note === 'string') {
                this._note = hydrated.note;
            }
            if (typeof hydrated.label === 'string') {
                this._propsLabel = hydrated.label;
            }
        }

        if (!this._built) {
            this._build();
        }

        if (this._labelEl) {
            this._labelEl.textContent = this._propsLabel || this.getAttribute('label') || 'Web Component';
        }
        if (this._countEl) {
            this._countEl.textContent = String(this._clicks);
        }
        if (this._inputEl) {
            this._inputEl.value = this._note;
        }

        this._abort?.abort();
        this._abort = new AbortController();
        const { signal } = this._abort;

        this.shadowRoot.getElementById('wc-btn')?.addEventListener('click', this._onClick, { signal });
        this._inputEl?.addEventListener('input', this._onInput, { signal });
        this._inputEl?.addEventListener('keydown', this._onKeydown, { signal });
    }

    disconnectedCallback() {
        this._abort?.abort();
        this._abort = null;
    }

    attributeChangedCallback(name, oldValue, newValue) {
        if (name !== 'label' || oldValue === newValue) return;
        if (this._labelEl) {
            this._labelEl.textContent = newValue || 'Web Component';
        }
    }

    _emitPadChange() {
        this.dispatchEvent(new CustomEvent('pad-change', {
            detail: { clicks: this._clicks, note: this._note },
            bubbles: true,
        }));
    }

    _build() {
        const template = document.createElement('template');
        template.innerHTML = `
            <style>
                :host {
                    display: block;
                    border: 1px dashed #6366f1;
                    border-radius: 8px;
                    padding: 12px;
                    background: #f8fafc;
                    margin-top: 8px;
                }
                .row { display: flex; gap: 8px; align-items: center; margin-bottom: 8px; }
                button {
                    background: #4f46e5; color: #fff; border: 0;
                    padding: 6px 10px; border-radius: 6px; cursor: pointer;
                }
                input {
                    width: 100%; box-sizing: border-box;
                    padding: 6px 8px; border: 1px solid #cbd5e1; border-radius: 6px;
                }
                small { color: #475569; }
            </style>
            <div class="row">
                <strong id="wc-label"></strong>
                <button type="button" id="wc-btn">Clics internos: <span id="wc-count">0</span></button>
            </div>
            <input id="wc-input" type="text" />
            <small>Si Datastar actualiza el bloque de servidor, este texto y contador no se pierden.</small>
        `;

        this.shadowRoot.appendChild(template.content.cloneNode(true));

        this._labelEl = this.shadowRoot.getElementById('wc-label');
        this._countEl = this.shadowRoot.getElementById('wc-count');
        this._inputEl = this.shadowRoot.getElementById('wc-input');
        if (this._inputEl) {
            this._inputEl.value = this._note;
        }

        this._built = true;
    }
}

if (!customElements.get('stardato-pad')) {
    customElements.define('stardato-pad', StardatoPad);
}

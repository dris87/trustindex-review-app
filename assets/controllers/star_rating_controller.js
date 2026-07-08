import { Controller } from '@hotwired/stimulus';

/*
 * Interactive star-rating picker.
 *
 * Progressive enhancement: the markup contains the real (accessible) radio
 * inputs 1–5. This controller hides them and renders five clickable stars that
 * fill on hover and lock on click, writing the chosen value back to the radios
 * so the Symfony form / Live Component receives it unchanged. Without JS the
 * plain radio buttons still work.
 */
export default class extends Controller {
    static targets = ['input', 'star'];
    static values = { selected: Number };

    connect() {
        // Reflect any pre-checked radio (e.g. after a validation re-render).
        const checked = this.inputTargets.find((i) => i.checked);
        this.selectedValue = checked ? Number(checked.value) : 0;
        this.render(this.selectedValue);
    }

    hover(event) {
        this.render(Number(event.currentTarget.dataset.value));
    }

    // Cursor left the widget: fall back to the locked selection, not the hover preview.
    reset() {
        this.render(this.selectedValue);
    }

    select(event) {
        const value = Number(event.currentTarget.dataset.value);
        this.selectedValue = value;

        const input = this.inputTargets.find((i) => Number(i.value) === value);
        if (input) {
            input.checked = true;
            // Manual change event so the Live Component picks up the new value.
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }
        this.render(value);
    }

    render(value) {
        this.starTargets.forEach((star) => {
            const on = Number(star.dataset.value) <= value;
            star.classList.toggle('is-active', on);
            star.textContent = on ? '★' : '☆';
        });
    }
}

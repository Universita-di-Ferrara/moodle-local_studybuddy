// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * StudyBuddy flashcards.
 *
 * @module     local_studybuddy/flashcards
 * @copyright  2026 Università degli Studi di Ferrara - Unife
 * @author     Andrea Bertelli <andrea.bertelli@unife.it>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['core/templates'], function(Templates) {
    /**
     * Decode HTML entities from a data attribute value.
     *
     * @param {String} value Encoded value.
     * @return {String}
     */
    var decodeHtml = function(value) {
        var textarea = document.createElement('textarea');
        textarea.innerHTML = String(value || '');
        return textarea.value;
    };

    /**
     * Initialise flashcards.
     *
     * @param {HTMLElement|undefined} root Root element.
     */
    var init = function(root) {
        root = root || document;

        root.querySelectorAll('[data-region="studybuddy-flashcards"]').forEach(function(container) {
            var cards = [];
            var index = 0;
            var revealed = false;
            var renderSequence = 0;

            try {
                cards = JSON.parse(decodeHtml(container.dataset.cards || '[]'));
            } catch (error) {
                window.console.error(error);
                return;
            }

            var progress = container.querySelector('[data-region="flashcard-progress"]');
            var flashcard = container.querySelector('.local-studybuddy-flashcard');
            var front = container.querySelector('[data-region="flashcard-front"]');
            var back = container.querySelector('[data-region="flashcard-back"]');
            var answer = container.querySelector('[data-region="flashcard-answer"]');
            var meta = container.querySelector('[data-region="flashcard-meta"]');
            var revealButton = container.querySelector('[data-action="reveal-answer"]');
            var previousButton = container.querySelector('[data-action="previous-card"]');
            var nextButton = container.querySelector('[data-action="next-card"]');
            var revealLabel = container.dataset.revealLabel || 'Reveal answer';
            var hideLabel = container.dataset.hideLabel || 'Hide answer';
            var hintLabel = container.dataset.hintLabel || 'Hint';
            var citationsLabel = container.dataset.citationsLabel || 'Sources';
            var pointerState = null;
            var isAnimating = false;

            if (!cards.length) {
                return;
            }

            var renderMeta = function(card, sequence) {
                var cardCitations = Array.isArray(card.citations) ? card.citations : [];
                var context = {
                    hashint: Boolean(card.hint),
                    hintlabel: hintLabel,
                    hint: String(card.hint || ''),
                    hascitations: cardCitations.length > 0,
                    citationslabel: citationsLabel,
                    citations: cardCitations.map(function(citation) {
                        return {label: String(citation.label || '')};
                    })
                };

                return Templates.renderForPromise('local_studybuddy/flashcard_meta', context).then(function(result) {
                    if (sequence === renderSequence) {
                        Templates.replaceNodeContents(meta, result.html, result.js);
                    }
                    return result;
                });
            };

            var render = function() {
                var card = cards[index] || {};
                var sequence = ++renderSequence;

                revealed = false;
                progress.textContent = card.progresslabel || ('Flashcard ' + (index + 1) + ' of ' + cards.length);
                front.textContent = String(card.front || '');
                answer.textContent = String(card.back || '');

                back.classList.add('d-none');
                revealButton.classList.remove('d-none');
                revealButton.textContent = revealLabel;

                previousButton.disabled = index === 0;
                nextButton.disabled = index === cards.length - 1;

                return renderMeta(card, sequence);
            };

            var moveToCard = function(nextIndex) {
                if (isAnimating || nextIndex < 0 || nextIndex >= cards.length || nextIndex === index) {
                    return Promise.resolve();
                }

                index = nextIndex;
                return render().catch(window.console.error);
            };

            var clearDragStyles = function() {
                if (!flashcard) {
                    return;
                }
                flashcard.classList.remove('is-dragging', 'is-exiting');
                flashcard.style.transform = '';
                flashcard.style.opacity = '';
            };

            var releasePointerCapture = function(pointerId) {
                if (!flashcard || typeof flashcard.hasPointerCapture !== 'function' ||
                        !flashcard.hasPointerCapture(pointerId)) {
                    return;
                }

                try {
                    flashcard.releasePointerCapture(pointerId);
                } catch (error) {
                    // The browser may already have released capture after a pointer cancellation.
                }
            };

            var cancelDrag = function() {
                if (pointerState) {
                    var pointerId = pointerState.id;
                    pointerState = null;
                    releasePointerCapture(pointerId);
                }
                clearDragStyles();
            };

            var startDrag = function(event) {
                if (!flashcard || event.button !== 0 || pointerState ||
                        event.target.closest('button, a, input, textarea, select, [contenteditable="true"]')) {
                    return;
                }

                pointerState = {
                    id: event.pointerId,
                    startX: event.clientX,
                    startY: event.clientY,
                    deltaX: 0,
                    dragging: false,
                    vertical: false
                };

                if (typeof flashcard.setPointerCapture === 'function') {
                    try {
                        flashcard.setPointerCapture(event.pointerId);
                    } catch (error) {
                        pointerState = null;
                    }
                }
            };

            var moveDrag = function(event) {
                if (!pointerState || pointerState.id !== event.pointerId || pointerState.vertical) {
                    return;
                }

                var deltaX = event.clientX - pointerState.startX;
                var deltaY = event.clientY - pointerState.startY;

                if (!pointerState.dragging && Math.max(Math.abs(deltaX), Math.abs(deltaY)) < 8) {
                    return;
                }

                if (!pointerState.dragging && Math.abs(deltaY) > Math.abs(deltaX)) {
                    pointerState.vertical = true;
                    return;
                }

                pointerState.dragging = true;
                pointerState.deltaX = deltaX;
                flashcard.classList.add('is-dragging');
                flashcard.style.transform = 'translateX(' + deltaX + 'px)';
                flashcard.style.opacity = String(Math.max(0.45, 1 - Math.abs(deltaX) / 420));
                event.preventDefault();
            };

            var finishDrag = function(event, cancelled) {
                if (!pointerState || pointerState.id !== event.pointerId) {
                    return;
                }

                var finished = pointerState;
                pointerState = null;
                releasePointerCapture(finished.id);
                flashcard.classList.remove('is-dragging');

                if (cancelled || !finished.dragging) {
                    clearDragStyles();
                    return;
                }

                var threshold = Math.max(72, flashcard.getBoundingClientRect().width * 0.22);
                var nextIndex = index;
                if (finished.deltaX <= -threshold && index < cards.length - 1) {
                    nextIndex++;
                } else if (finished.deltaX >= threshold && index > 0) {
                    nextIndex--;
                }

                if (nextIndex === index) {
                    clearDragStyles();
                    return;
                }

                isAnimating = true;
                flashcard.classList.add('is-exiting');
                flashcard.style.transform = finished.deltaX < 0 ? 'translateX(-110%)' : 'translateX(110%)';
                flashcard.style.opacity = '0';

                window.setTimeout(function() {
                    index = nextIndex;
                    clearDragStyles();
                    render().catch(window.console.error).finally(function() {
                        isAnimating = false;
                    });
                }, 180);
            };

            if (flashcard) {
                flashcard.addEventListener('pointerdown', startDrag);
                // Listen on window too, so pointerup still clears the drag if capture fails.
                window.addEventListener('pointermove', moveDrag);
                window.addEventListener('pointerup', function(event) {
                    finishDrag(event, false);
                });
                window.addEventListener('pointercancel', function(event) {
                    finishDrag(event, true);
                });
                flashcard.addEventListener('lostpointercapture', function(event) {
                    if (pointerState && pointerState.id === event.pointerId) {
                        cancelDrag();
                    }
                });
                window.addEventListener('blur', cancelDrag);
            }

            container.addEventListener('keydown', function(event) {
                if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey ||
                        event.target.closest('input, textarea, select, [contenteditable="true"]')) {
                    return;
                }

                if (event.key === 'ArrowLeft' && index > 0) {
                    event.preventDefault();
                    moveToCard(index - 1);
                } else if (event.key === 'ArrowRight' && index < cards.length - 1) {
                    event.preventDefault();
                    moveToCard(index + 1);
                }
            });

            revealButton.addEventListener('click', function() {
                revealed = !revealed;
                back.classList.toggle('d-none', !revealed);
                revealButton.textContent = revealed ? hideLabel : revealLabel;
            });

            previousButton.addEventListener('click', function() {
                moveToCard(index - 1);
            });

            nextButton.addEventListener('click', function() {
                moveToCard(index + 1);
            });

            render().catch(window.console.error);
        });
    };

    return {
        init: init
    };
});

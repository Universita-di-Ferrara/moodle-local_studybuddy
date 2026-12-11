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
 * StudyBuddy MindElixir concept map renderer.
 *
 * @module     local_studybuddy/conceptmap
 * @copyright  2026 Università degli Studi di Ferrara - Unife
 * @author     Andrea Bertelli <andrea.bertelli@unife.it>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['local_studybuddy/mindelixir'], function(MindElixirLoader) {
    var counter = 0;
    var zoomStep = 1.2;

    var getMindElixir = function() {
        if (MindElixirLoader && typeof MindElixirLoader.load === 'function') {
            return MindElixirLoader.load();
        }

        return Promise.resolve(MindElixirLoader);
    };

    var escapeHtml = function(text) {
        return String(text || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    };

    var renderTopic = function(topic) {
        var lines = String(topic || '').split('\n');
        var title = escapeHtml(lines.shift() || '');
        var description = escapeHtml(lines.join('\n').trim());
        var html = '<span class="d-block local-studybuddy-mindmap-topic-title">' + title + '</span>';

        if (description !== '') {
            html += '<span class="d-block mt-1 local-studybuddy-mindmap-topic-description">' + description + '</span>';
        }

        return html;
    };

    /**
     * Scale the complete concept map to fit inside its viewport.
     *
     * @param {HTMLElement} canvas Canvas wrapper.
     * @param {Object} mind MindElixir instance.
     */
    var fitViewportToMap = function(canvas, mind) {
        var container = canvas.querySelector('.map-container');

        if (!container || !mind || !mind.map || typeof mind.scaleFit !== 'function') {
            return;
        }

        if (container.getBoundingClientRect().width <= 0 || container.getBoundingClientRect().height <= 0) {
            return;
        }

        mind.scaleFit();
    };

    /**
     * Collapse descendants on phones so the initial map stays readable.
     *
     * @param {Object} node MindElixir node data.
     * @param {boolean} isRoot Whether this is the root node.
     */
    var collapseMobileBranches = function(node, isRoot) {
        if (!node || !Array.isArray(node.children) || node.children.length === 0) {
            return;
        }

        node.expanded = isRoot;
        node.children.forEach(function(child) {
            collapseMobileBranches(child, false);
        });
    };

    var renderMap = function(canvas, layout, MindElixir, onReady) {
        var renderid = (canvas._studybuddyRenderId || 0) + 1;
        canvas._studybuddyRenderId = renderid;
        var rawdata = canvas.dataset.mindmap || '{}';
        var data;

        try {
            data = JSON.parse(rawdata);
        } catch (error) {
            canvas.classList.add('local-studybuddy-mindmap-error');
            canvas.setAttribute('aria-busy', 'false');
            window.console.error(error);
            return;
        }

        var mobile = window.matchMedia('(max-width: 767.98px)').matches;
        if (mobile && data.nodeData) {
            collapseMobileBranches(data.nodeData, true);
        }

        if (!canvas.id) {
            counter++;
            canvas.id = 'local-studybuddy-mindmap-' + counter;
        }

        canvas.innerHTML = '';

        var mind = new MindElixir({
            el: '#' + canvas.id,
            editable: false,
            nodeMenu: true,
            toolBar: false,
            contextMenu: false,
            compact: true,
            // Keep the zoom anchor consistent with scaleFit(), which centres all nodes.
            alignment: 'nodes',
            direction: layout === 'horizontal' ? MindElixir.RIGHT : MindElixir.DOWN,
            theme: MindElixir.THEME,
            markdown: renderTopic
        });

        canvas._studybuddyMind = mind;
        canvas.dataset.userZoomed = '0';

        Promise.resolve(mind.init(data)).then(function() {
            if (canvas._studybuddyRenderId !== renderid) {
                return null;
            }
            if (typeof onReady === 'function') {
                onReady(mind);
            }
            window.requestAnimationFrame(function() {
                fitViewportToMap(canvas, mind);
                window.requestAnimationFrame(function() {
                    fitViewportToMap(canvas, mind);
                    canvas.setAttribute('aria-busy', 'false');
                });
            });
            return true;
        }).catch(function(error) {
            if (canvas._studybuddyRenderId !== renderid) {
                return;
            }
            canvas.classList.add('local-studybuddy-mindmap-error');
            canvas.setAttribute('aria-busy', 'false');
            window.console.error(error);
        });
    };

    /**
     * Apply a bounded zoom change to the current map.
     *
     * @param {HTMLElement} canvas Canvas wrapper.
     * @param {number} factor Zoom multiplier.
     */
    var zoomMap = function(canvas, factor) {
        var mind = canvas._studybuddyMind;

        if (!mind || typeof mind.scale !== 'function' || !mind.scaleVal) {
            return;
        }

        var nextScale = mind.scaleVal * factor;
        var minScale = typeof mind.scaleMin === 'number' ? mind.scaleMin : 0.1;
        var maxScale = typeof mind.scaleMax === 'number' ? mind.scaleMax : 4;

        if (factor < 1 && mind.scaleVal <= minScale) {
            return;
        }

        mind.scale(Math.max(minScale, Math.min(maxScale, nextScale)));
        canvas.dataset.userZoomed = '1';
    };

    /**
     * Choose the initial map orientation for the current viewport.
     *
     * @return {string} Initial layout name.
     */
    var getDefaultLayout = function() {
        return window.matchMedia('(max-width: 767.98px)').matches ? 'horizontal' : 'vertical';
    };

    /**
     * Keep the selected button and the map orientation in sync.
     *
     * @param {HTMLElement} map Concept map wrapper.
     * @param {string} layout Selected layout name.
     */
    var updateLayoutControls = function(map, layout) {
        map.classList.toggle('local-studybuddy-conceptmap-vertical', layout === 'vertical');
        map.classList.toggle('local-studybuddy-conceptmap-horizontal', layout === 'horizontal');
        map.dataset.layout = layout;

        map.querySelectorAll('[data-conceptmap-layout]').forEach(function(button) {
            var selected = button.dataset.conceptmapLayout === layout;
            button.classList.toggle('active', selected);
            button.setAttribute('aria-pressed', selected ? 'true' : 'false');
        });
    };

    /**
     * Return a readable title from a MindElixir topic.
     *
     * @param {string} topic Topic title and optional description.
     * @return {string} Topic title.
     */
    var getTopicTitle = function(topic) {
        return String(topic || '').split('\n')[0].trim();
    };

    var init = function(root) {
        root = root || document;

        root.querySelectorAll('[data-region="conceptmap"]').forEach(function(map) {
            var canvas = map.querySelector('[data-region="studybuddy-mindmap"]');
            var outline = map.querySelector('[data-region="conceptmap-outline"]');
            var focusbutton = map.querySelector('[data-conceptmap-focus]');
            var overviewbutton = map.querySelector('[data-conceptmap-overview]');
            var focusstatus = map.querySelector('[data-region="conceptmap-status"]');
            var viewbuttons = map.querySelectorAll('[data-conceptmap-view]');
            var mobilemedia = window.matchMedia('(max-width: 767.98px)');

            if (!canvas || map.dataset.studybuddyInitialised === '1') {
                return;
            }

            map.dataset.studybuddyInitialised = '1';
            var layout = getDefaultLayout();
            updateLayoutControls(map, layout);

            var currentMind = null;
            var selectedNodeId = null;

            var updateView = function(view) {
                map.dataset.conceptmapView = view;
                canvas.hidden = view === 'outline';

                if (outline) {
                    outline.open = view === 'outline';
                }

                viewbuttons.forEach(function(button) {
                    var selected = button.dataset.conceptmapView === view;
                    button.classList.toggle('active', selected);
                    button.setAttribute('aria-pressed', selected ? 'true' : 'false');
                });
            };

            var clearFocusState = function() {
                selectedNodeId = null;
                if (focusbutton) {
                    focusbutton.hidden = true;
                }
                if (overviewbutton) {
                    overviewbutton.hidden = true;
                }
                if (focusstatus) {
                    focusstatus.textContent = focusstatus.dataset.hint || '';
                }
            };

            var configureMind = function(mind) {
                currentMind = mind;
                clearFocusState();

                if (!mind.bus || typeof mind.bus.addListener !== 'function') {
                    return;
                }

                mind.bus.addListener('selectNodes', function(nodes) {
                    var selected = Array.isArray(nodes) && nodes.length ? nodes[nodes.length - 1] : null;
                    selectedNodeId = selected && selected.parent ? selected.id : null;
                    if (focusbutton) {
                        focusbutton.hidden = !selectedNodeId;
                    }
                });

                mind.bus.addListener('unselectNodes', function() {
                    if (!mind.currentNodes || mind.currentNodes.length === 0) {
                        clearFocusState();
                    }
                });
            };

            updateView('map');

            viewbuttons.forEach(function(button) {
                button.addEventListener('click', function() {
                    updateView(button.dataset.conceptmapView || 'map');
                });
            });

            if (outline) {
                outline.addEventListener('toggle', function() {
                    if (mobilemedia.matches) {
                        updateView(outline.open ? 'outline' : 'map');
                    }
                });
            }

            var handleViewportChange = function(event) {
                if (!event.matches) {
                    updateView('map');
                }
            };
            if (typeof mobilemedia.addEventListener === 'function') {
                mobilemedia.addEventListener('change', handleViewportChange);
            } else if (typeof mobilemedia.addListener === 'function') {
                mobilemedia.addListener(handleViewportChange);
            }

            if (focusbutton) {
                focusbutton.addEventListener('click', function() {
                    if (!currentMind || !selectedNodeId || typeof currentMind.findEle !== 'function' ||
                            typeof currentMind.focusNode !== 'function') {
                        return;
                    }

                    var node = currentMind.findEle(selectedNodeId);
                    if (!node) {
                        return;
                    }

                    var title = getTopicTitle(node.nodeObj.topic);
                    currentMind.focusNode(node);
                    clearFocusState();
                    if (overviewbutton) {
                        overviewbutton.hidden = false;
                    }
                    if (focusstatus) {
                        focusstatus.textContent = focusstatus.dataset.focusprefix + ': ' + title;
                    }
                    if (overviewbutton) {
                        overviewbutton.focus();
                    }

                    window.requestAnimationFrame(function() {
                        var focusedroot = canvas.querySelector('me-root me-tpc');
                        if (focusedroot && focusedroot.nodeObj.children && focusedroot.nodeObj.children.length &&
                                focusedroot.nodeObj.expanded === false && typeof currentMind.expandNode === 'function') {
                            currentMind.expandNode(focusedroot, true);
                        }
                        fitViewportToMap(canvas, currentMind);
                    });
                });
            }

            if (overviewbutton) {
                overviewbutton.addEventListener('click', function() {
                    if (currentMind && currentMind.isFocusMode && typeof currentMind.cancelFocus === 'function') {
                        currentMind.cancelFocus();
                    }
                    clearFocusState();
                    canvas.dataset.userZoomed = '0';
                    if (currentMind && currentMind.container) {
                        currentMind.container.focus();
                    }
                    window.requestAnimationFrame(function() {
                        fitViewportToMap(canvas, currentMind);
                    });
                });
            }

            getMindElixir().then(function(MindElixir) {
                renderMap(canvas, layout, MindElixir, configureMind);

                map.querySelectorAll('[data-conceptmap-zoom]').forEach(function(button) {
                    button.addEventListener('click', function() {
                        var action = button.dataset.conceptmapZoom;

                        if (action === 'in') {
                            zoomMap(canvas, zoomStep);
                        } else if (action === 'out') {
                            zoomMap(canvas, 1 / zoomStep);
                        } else if (action === 'fit') {
                            if (currentMind && currentMind.isFocusMode && typeof currentMind.cancelFocus === 'function') {
                                currentMind.cancelFocus();
                            }
                            if (currentMind && typeof currentMind.expandNodeAll === 'function') {
                                var root = canvas.querySelector('me-root me-tpc');
                                if (root) {
                                    currentMind.expandNodeAll(root, true);
                                }
                            }
                            clearFocusState();
                            if (overviewbutton) {
                                overviewbutton.hidden = true;
                            }
                            canvas.dataset.userZoomed = '0';
                            window.requestAnimationFrame(function() {
                                fitViewportToMap(canvas, currentMind);
                            });
                        }
                    });
                });

                if (typeof window.ResizeObserver === 'function') {
                    canvas.studybuddyResizeObserver = new window.ResizeObserver(function() {
                        if (canvas.dataset.userZoomed !== '1') {
                            fitViewportToMap(canvas, canvas._studybuddyMind);
                        }
                    });
                    canvas.studybuddyResizeObserver.observe(canvas);
                }

                map.querySelectorAll('[data-conceptmap-layout]').forEach(function(button) {
                    button.addEventListener('click', function() {
                        layout = button.dataset.conceptmapLayout || 'vertical';
                        updateLayoutControls(map, layout);
                        if (currentMind && currentMind.isFocusMode && typeof currentMind.cancelFocus === 'function') {
                            currentMind.cancelFocus();
                        }
                        renderMap(canvas, layout, MindElixir, configureMind);
                    });
                });
                return MindElixir;
            }).catch(function(error) {
                canvas.classList.add('local-studybuddy-mindmap-error');
                canvas.setAttribute('aria-busy', 'false');
                window.console.error(error);
            });
        });
    };

    return {
        init: init
    };
});

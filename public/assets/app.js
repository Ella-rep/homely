// Homely — JS minimal : bascule clair/sombre, ouverture des modales,
// disparition auto des messages flash, préremplissage du formulaire de
// pièce depuis le catalogue suggéré. Toute la logique métier (statuts,
// dates, pourcentages) reste côté serveur (Twig affiche les valeurs
// calculées par src/Service/Dirtiness.php).

(function () {
    var toggle = document.getElementById('themeToggle');
    if (toggle) {
        toggle.addEventListener('click', function () {
            var root = document.documentElement;
            var next = root.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
            root.setAttribute('data-theme', next);
            var meta = document.getElementById('themeColor');
            if (meta) meta.setAttribute('content', next === 'light' ? '#f6f1ff' : '#151225');
            try {
                localStorage.setItem('homely-theme', next);
            } catch (e) {
                /* stockage indisponible : le thème reste valable pour la session */
            }
        });
    }
})();

(function () {
    document.querySelectorAll('[data-open-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var dialog = document.getElementById(btn.getAttribute('data-open-modal'));
            var parent = btn.closest('dialog');
            if (parent && parent !== dialog) {
                parent.close();
            }
            if (dialog && typeof dialog.showModal === 'function') {
                dialog.showModal();
            }
        });
    });

    document.querySelectorAll('dialog.sheet-dialog').forEach(function (dialog) {
        dialog.querySelectorAll('[data-close-modal]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                dialog.close();
            });
        });

        // Ferme la modale en cliquant sur le fond (backdrop).
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) {
                dialog.close();
            }
        });
    });
})();

(function () {
    document.querySelectorAll('[data-flash]').forEach(function (flash) {
        setTimeout(function () {
            flash.classList.add('flash-hide');
        }, 3200);
    });

    // Toast « Annuler » : visible plus longtemps (fenêtre d'annulation).
    document.querySelectorAll('[data-toast]').forEach(function (toast) {
        setTimeout(function () {
            toast.classList.add('flash-hide');
            setTimeout(function () {
                toast.remove();
            }, 350);
        }, 8000);
    });
})();

(function () {
    // Confirmation en bottom sheet (remplace window.confirm, qui casse le
    // thème). Usage : <form data-confirm="Message ?" data-confirm-label="Supprimer">
    // ou window.homelyConfirm(message, label, callback).
    var dialog = document.getElementById('confirmModal');
    if (!dialog) {
        return;
    }
    var message = document.getElementById('confirmMessage');
    var okBtn = document.getElementById('confirmOk');
    var pending = null;

    function ask(text, label, callback) {
        message.textContent = text;
        okBtn.textContent = label || 'Confirmer';
        pending = callback;
        dialog.showModal();
    }

    okBtn.addEventListener('click', function () {
        var callback = pending;
        pending = null;
        dialog.close();
        if (callback) {
            callback();
        }
    });
    dialog.addEventListener('close', function () {
        pending = null;
    });

    document.addEventListener('submit', function (event) {
        var form = event.target;
        var text = form.getAttribute && form.getAttribute('data-confirm');
        if (!text) {
            return;
        }
        event.preventDefault();
        ask(text, form.getAttribute('data-confirm-label'), function () {
            form.submit();
        });
    });

    window.homelyConfirm = ask;
})();

(function () {
    // Menu déroulant maison (remplace le <select> natif : son popup ignore
    // notre thème sombre sur certains Chrome/Windows — fond blanc, texte
    // clair illisible — même avec color-scheme). Préremplit le nom et la
    // couleur de la pièce à la sélection — purement cosmétique, les champs
    // restent modifiables librement avant envoi.
    var wrapper = document.querySelector('[data-room-catalog]');
    if (!wrapper) {
        return;
    }

    var trigger = wrapper.querySelector('[data-custom-select-trigger]');
    var label = wrapper.querySelector('[data-custom-select-label]');
    var list = wrapper.querySelector('[data-custom-select-list]');
    var options = Array.prototype.slice.call(list.querySelectorAll('[role="option"]'));
    var nameInput = document.getElementById('roomNameInput');
    var form = wrapper.closest('form');
    var typeIdInput = document.getElementById('roomTypeIdInput');

    function closeList() {
        list.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
    }

    function openList() {
        list.hidden = false;
        trigger.setAttribute('aria-expanded', 'true');
    }

    function selectOption(option) {
        options.forEach(function (o) {
            o.setAttribute('aria-selected', o === option ? 'true' : 'false');
        });
        label.textContent = option.textContent;

        if (typeIdInput) {
            typeIdInput.value = option.getAttribute('data-id') || '';
        }
        var value = option.getAttribute('data-value');
        if (!value) {
            return;
        }
        if (nameInput) {
            nameInput.value = value;
        }
        var color = option.getAttribute('data-color');
        if (form && color) {
            // Couleur proposée pour ce type de pièce : on coche la pastille correspondante.
            form.querySelectorAll('input[name="color"]').forEach(function (radio) {
                radio.checked = radio.value.toLowerCase() === color.toLowerCase();
            });
        }
    }

    trigger.addEventListener('click', function () {
        if (list.hidden) {
            openList();
        } else {
            closeList();
        }
    });

    options.forEach(function (option) {
        option.addEventListener('click', function () {
            selectOption(option);
            closeList();
            trigger.focus();
        });
    });

    document.addEventListener('click', function (event) {
        if (!wrapper.contains(event.target)) {
            closeList();
        }
    });

    wrapper.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeList();
            trigger.focus();
            return;
        }
        if ((event.key === 'ArrowDown' || event.key === 'ArrowUp') && !list.hidden) {
            event.preventDefault();
            var current = -1;
            options.forEach(function (o, index) {
                if (o.getAttribute('aria-selected') === 'true') {
                    current = index;
                }
            });
            var next = event.key === 'ArrowDown'
                ? Math.min(options.length - 1, current + 1)
                : Math.max(0, current - 1);
            selectOption(options[next]);
        }
    });

    // Repart de zéro à chaque fermeture de la modale de création.
    var dialog = wrapper.closest('dialog');
    if (dialog) {
        dialog.addEventListener('close', function () {
            closeList();
            selectOption(options[0]);
        });
    }
})();

(function () {
    // Paramètres : copie du code du foyer dans le presse-papiers.
    var copyBtn = document.getElementById('copyInviteCode');
    if (copyBtn) {
        copyBtn.addEventListener('click', function () {
            var code = copyBtn.getAttribute('data-code') || '';
            var done = function () {
                var original = copyBtn.textContent;
                copyBtn.textContent = 'Copié !';
                setTimeout(function () {
                    copyBtn.textContent = original;
                }, 1600);
            };

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(code).then(done, done);
            } else {
                var helper = document.createElement('textarea');
                helper.value = code;
                helper.style.position = 'fixed';
                helper.style.opacity = '0';
                document.body.appendChild(helper);
                helper.select();
                try {
                    document.execCommand('copy');
                } catch (e) {
                    /* copie indisponible : le code reste affiché à l'écran */
                }
                document.body.removeChild(helper);
                done();
            }
        });
    }
})();

(function () {
    // Paramètres : préremplit la modale d'édition de tâche depuis le bouton
    // crayon cliqué (nom, fréquence, dernière date), et branche le bouton
    // Supprimer sur le formulaire de suppression dédié.
    var editButtons = document.querySelectorAll('.settings-task-edit');
    if (editButtons.length === 0) {
        return;
    }

    var form = document.getElementById('taskEditForm');
    var deleteForm = document.getElementById('taskDeleteForm');
    var title = document.getElementById('taskEditTitle');
    var nameInput = document.getElementById('taskEditName');
    var frequencyInput = document.getElementById('taskEditFrequency');
    var lastDoneInput = document.getElementById('taskEditLastDone');
    var deleteBtn = document.getElementById('taskEditDelete');
    var helpField = document.getElementById('taskEditHelpField');
    var helpInput = document.getElementById('taskEditHelp');
    var helpReset = document.getElementById('taskEditHelpReset');

    editButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = btn.getAttribute('data-task-id');
            form.action = btn.getAttribute('data-update-url') || '/parametres/taches/' + id;
            deleteForm.action = btn.getAttribute('data-delete-url') || '/parametres/taches/' + id + '/supprimer';
            title.textContent = 'Modifier « ' + btn.getAttribute('data-task-name') + ' »';
            nameInput.value = btn.getAttribute('data-task-name') || '';
            frequencyInput.value = btn.getAttribute('data-task-frequency') || '7';
            document.getElementById('taskEditPoints').value = btn.getAttribute('data-task-points') || '1';
            lastDoneInput.value = btn.getAttribute('data-task-last-done') || '';

            // Aide : seulement depuis la page d'une pièce (le bouton porte data-task-help).
            var help = btn.getAttribute('data-task-help');
            if (helpInput) {
                helpField.hidden = help === null;
                helpInput.disabled = help === null;
                helpInput.value = help || '';
                helpReset.hidden = !btn.getAttribute('data-task-help-resettable');
            }
        });
    });

    if (deleteBtn) {
        deleteBtn.addEventListener('click', function () {
            var taskName = nameInput.value || 'cette tâche';
            var text = 'Supprimer « ' + taskName + ' » ? Son historique de nettoyage sera aussi supprimé.';
            var editDialog = deleteBtn.closest('dialog');
            if (editDialog) {
                editDialog.close();
            }
            if (typeof window.homelyConfirm === 'function') {
                window.homelyConfirm(text, 'Supprimer', function () {
                    deleteForm.submit();
                });
            } else if (window.confirm(text)) {
                deleteForm.submit();
            }
        });
    }
})();

(function () {
    // Paramètres : modale de changement de couleur d'une pièce (palette uniquement).
    var buttons = document.querySelectorAll('[data-open-modal="roomColorModal"]');
    var form = document.getElementById('roomColorForm');
    if (buttons.length === 0 || !form) {
        return;
    }
    var title = document.getElementById('roomColorTitle');

    buttons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            form.action = btn.getAttribute('data-update-url') || '';
            title.textContent = 'Couleur de « ' + (btn.getAttribute('data-room-name') || '') + ' »';
            var current = (btn.getAttribute('data-room-color') || '').toLowerCase();
            var matched = false;
            form.querySelectorAll('input[name="color"]').forEach(function (radio) {
                radio.checked = radio.value.toLowerCase() === current;
                matched = matched || radio.checked;
            });
            if (!matched) {
                var first = form.querySelector('input[name="color"]');
                if (first) {
                    first.checked = true;
                }
            }
        });
    });
})();

(function () {
    // Tâches ponctuelles : préremplit la modale de modification depuis le bouton crayon.
    var form = document.getElementById('specialTaskEditForm');
    if (!form) return;
    document.querySelectorAll('[data-open-modal="specialTaskEditModal"]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            form.action = btn.getAttribute('data-update-url') || '';
            document.getElementById('specialEditName').value = btn.getAttribute('data-task-name') || '';
            document.getElementById('specialEditNotes').value = btn.getAttribute('data-task-notes') || '';
            document.getElementById('specialEditDue').value = btn.getAttribute('data-task-due') || '';
            document.getElementById('specialEditPoints').value = btn.getAttribute('data-task-points') || '1';
        });
    });
})();

(function () {
    // Courses : préremplit la modale « rayon » depuis le bouton étiquette cliqué.
    var form = document.getElementById('shoppingCatForm');
    if (!form) return;
    document.querySelectorAll('[data-open-modal="shoppingCatModal"]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            form.action = btn.getAttribute('data-update-url') || '';
            var delForm = document.getElementById('shoppingDelForm');
            if (delForm) delForm.action = btn.getAttribute('data-delete-url') || '';
            document.getElementById('shoppingCatTitle').textContent = 'Rayon de « ' + (btn.getAttribute('data-item-name') || '') + ' »';
            var fresh = form.querySelector('input[name="new_category"]');
            if (fresh) fresh.value = '';
            var current = btn.getAttribute('data-item-category');
            form.querySelectorAll('input[name="category"]').forEach(function (radio) {
                radio.checked = radio.value === current;
            });
            var icon = btn.getAttribute('data-item-icon') || '';
            form.querySelectorAll('input[name="icon"]').forEach(function (radio) {
                radio.checked = radio.value === icon;
            });
            var picker = form.querySelector('.shop-icon-picker');
            if (picker) picker.scrollTop = 0;
        });
    });
})();

(function () {
    // Courses : recherche/suggestions en direct dans la barre d'ajout.
    var form = document.getElementById('shoppingAddForm');
    var dataEl = document.getElementById('shopSuggestData');
    if (!form || !dataEl) return;
    var data = [];
    try { data = JSON.parse(dataEl.textContent) || []; } catch (e) { data = []; }
    var input = form.querySelector('input[name="name"]');
    var box = document.getElementById('shopSuggest');
    var list = document.getElementById('shopSuggestList');
    var newCat = document.getElementById('shopNewCat');
    function norm(s) { return String(s).toLowerCase().replace(/\s+/g, ' ').trim(); }
    function el(tag, cls, text) {
        var n = document.createElement(tag);
        if (cls) n.className = cls;
        if (text) n.textContent = text;
        return n;
    }
    function pick(d) {
        input.value = d.l;
        var auto = form.querySelector('input[name="category"][value=""]');
        if (auto) auto.checked = true;
        var autoIcon = form.querySelector('input[name="icon"][value=""]');
        if (autoIcon) { autoIcon.checked = true; autoIcon.dispatchEvent(new Event('change', { bubbles: true })); }
        if (form.requestSubmit) form.requestSubmit(); else form.submit();
    }
    function render() {
        var raw = input.value.trim();
        var q = norm(raw);
        list.textContent = '';
        var items;
        if (!q) {
            items = data.filter(function (d) { return !d.p; }).slice(0, 8);
            if (items.length) list.appendChild(el('div', 'shop-sug-head', 'Habituels'));
        } else {
            items = data.filter(function (d) { return norm(d.l).indexOf(q) !== -1; }).slice(0, 6);
        }
        items.forEach(function (d) {
            var b = el('button', 'shop-sug-row');
            b.type = 'button';
            var lab = el('span', 'shop-sug-label');
            if (d.i) {
                var im = document.createElement('img');
                im.className = 'emoji'; im.width = 22; im.height = 22; im.alt = ''; im.src = '/assets/icons/emoji/' + d.i + '.svg';
                lab.appendChild(im);
            }
            lab.appendChild(document.createTextNode(d.l));
            b.appendChild(lab);
            b.appendChild(el('span', 'shop-sug-meta', d.p ? 'Déjà dans la liste' : d.c));
            if (d.p) b.disabled = true; else b.addEventListener('click', function () { pick(d); });
            list.appendChild(b);
        });
        var exact = data.some(function (d) { return norm(d.l) === q; });
        var isNew = q !== '' && !exact;
        if (isNew) {
            var add = el('button', 'shop-sug-row shop-sug-new');
            add.type = 'submit';
            add.appendChild(el('span', '', 'Ajouter « ' + raw + ' »'));
            list.appendChild(add);
        }
        newCat.hidden = !isNew;
        box.hidden = list.children.length === 0 && newCat.hidden;
    }
    // Aperçu de l'icône choisie dans le panneau « nouvel article ».
    var current = document.getElementById('shopNewIconCurrent');
    form.querySelectorAll('input[name="icon"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            if (!current) return;
            current.textContent = '';
            var img = radio.parentNode.querySelector('img');
            if (radio.value && img) { current.appendChild(img.cloneNode(true)); } else { current.textContent = 'Auto'; }
        });
    });
    input.addEventListener('input', render);
    input.addEventListener('focus', render);
    document.addEventListener('click', function (e) { if (!form.contains(e.target)) box.hidden = true; });
    input.addEventListener('keydown', function (e) { if (e.key === 'Escape') box.hidden = true; });
})();

if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
        navigator.serviceWorker.register('/sw.js').catch(function () {});
    });
}

// Pastille de l'icône : reflète les articles restants (courses) ; on ferme seulement les notifications déjà affichées.
(function () {
    function sync() {
        var count = parseInt(document.body.getAttribute('data-app-badge') || '0', 10) || 0;
        if (navigator.setAppBadge) {
            (count > 0 ? navigator.setAppBadge(count) : navigator.clearAppBadge()).catch(function () {});
        }
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.ready
                .then(function (reg) { return reg.getNotifications(); })
                .then(function (list) {
                    list.forEach(function (n) { n.close(); });
                })
                .catch(function () {});
        }
    }
    sync();
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible') { sync(); }
    });
})();

// Paramètres : activer / désactiver / tester les notifications push sur cet appareil.
(function () {
    var section = document.getElementById('pushSection');
    if (!section) { return; }

    var statusEl = document.getElementById('pushStatus');
    var toggle = document.getElementById('pushToggle');
    var testRow = document.getElementById('pushTestRow');
    var testBtn = document.getElementById('pushTest');
    var key = section.getAttribute('data-vapid-key');
    var csrf = section.getAttribute('data-csrf');
    var current = null;

    function setStatus(text) { statusEl.textContent = text; }

    if (!key) { setStatus('Non configurées sur le serveur.'); return; }
    if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
        setStatus("Indisponibles ici. Sur iPhone : ajoute d'abord Homely à l'écran d'accueil, puis rouvre l'app.");
        return;
    }

    function keyToBytes(b64url) {
        var pad = '='.repeat((4 - (b64url.length % 4)) % 4);
        var raw = atob((b64url + pad).replace(/-/g, '+').replace(/_/g, '/'));
        var bytes = new Uint8Array(raw.length);
        for (var i = 0; i < raw.length; i++) { bytes[i] = raw.charCodeAt(i); }
        return bytes;
    }

    function post(url, body) {
        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
            body: JSON.stringify(body || {})
        });
    }

    function render(sub) {
        current = sub;
        toggle.hidden = false;
        testRow.hidden = !sub;
        if (Notification.permission === 'denied') {
            toggle.hidden = true;
            setStatus('Bloquées : autorise-les dans les réglages du navigateur ou du téléphone.');
        } else if (sub) {
            toggle.textContent = 'Désactiver';
            setStatus('Activées sur cet appareil.');
        } else {
            toggle.textContent = 'Activer';
            setStatus('Désactivées sur cet appareil.');
        }
    }

    function fail(message) { setStatus(message); toggle.disabled = false; }

    function subscribe() {
        // requestPermission doit être appelé directement dans le clic (exigé par iOS).
        Notification.requestPermission().then(function (permission) {
            if (permission !== 'granted') { render(null); return null; }
            return navigator.serviceWorker.ready
                .then(function (reg) {
                    return reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: keyToBytes(key) });
                })
                .then(function (sub) {
                    return post('/push/abonner', sub.toJSON()).then(function (res) {
                        if (!res.ok) { return sub.unsubscribe().then(function () { throw new Error('refus'); }); }
                        render(sub);
                    });
                });
        }).then(function () { toggle.disabled = false; })
          .catch(function () { fail("Activation impossible. Réessaie, ou vérifie que l'app est bien installée."); });
    }

    function unsubscribe() {
        var sub = current;
        post('/push/desabonner', { endpoint: sub.endpoint })
            .then(function () { return sub.unsubscribe(); })
            .then(function () { render(null); toggle.disabled = false; })
            .catch(function () { fail('Désactivation impossible.'); });
    }

    toggle.addEventListener('click', function () {
        toggle.disabled = true;
        if (current) { unsubscribe(); } else { subscribe(); }
    });

    testBtn.addEventListener('click', function () {
        testBtn.disabled = true;
        post('/push/test').then(function (res) {
            if (!res.ok) { return res.json().then(function (d) { throw new Error(d.error || 'erreur'); }); }
            setStatus('Notification de test envoyée.');
        }).catch(function (e) { setStatus('Test impossible : ' + e.message); })
          .then(function () { testBtn.disabled = false; });
    });

    navigator.serviceWorker.ready
        .then(function (reg) { return reg.pushManager.getSubscription(); })
        .then(render)
        .catch(function () { setStatus('Indisponibles pour le moment.'); });
})();

(function () {
    // Courses : renommage d'un rayon en place (Entrée ou sortie du champ si le nom a changé).
    document.querySelectorAll('.shop-rayon-rename input[name="new_name"]').forEach(function (input) {
        var initial = input.value;
        input.addEventListener('change', function () {
            if (input.value.trim() !== '' && input.value !== initial && input.form) {
                input.form.requestSubmit ? input.form.requestSubmit() : input.form.submit();
            }
        });
    });
})();

(function () {
    // Courses : la couleur d'un rayon s'enregistre au relâchement du curseur.
    document.querySelectorAll('.shop-rayon-hue input[type="range"]').forEach(function (range) {
        range.addEventListener('change', function () {
            if (range.form) { range.form.requestSubmit ? range.form.requestSubmit() : range.form.submit(); }
        });
    });
})();

(function () {
    // Aide ménage : remplit le panneau depuis le bouton ampoule.
    document.querySelectorAll('.task-help').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('taskHelpTitle').textContent = btn.getAttribute('data-help-title');
            document.getElementById('taskHelpSource').textContent = btn.getAttribute('data-help-source');
            document.getElementById('taskHelpText').textContent = btn.getAttribute('data-help-text');
        });
    });
})();


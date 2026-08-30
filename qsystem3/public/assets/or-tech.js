(() => {
    document.querySelectorAll('[data-name-combobox]').forEach(combobox => {
        const input = combobox.querySelector('input');
        const options = combobox.querySelector('[data-name-options]');
        if (!input || !options) return;
        const choices = () => [...combobox.querySelectorAll('[data-name-option]')];
        const show = () => {
            const query = input.value.trim().toLowerCase();
            let visible = 0;
            choices().forEach(choice => {
                choice.hidden = query !== '' && !choice.dataset.nameOption.toLowerCase().includes(query);
                if (!choice.hidden) visible++;
            });
            options.hidden = visible === 0;
            input.setAttribute('aria-expanded', visible === 0 ? 'false' : 'true');
        };
        const hide = () => {
            options.hidden = true;
            input.setAttribute('aria-expanded', 'false');
        };
        input.addEventListener('focus', show);
        input.addEventListener('click', show);
        input.addEventListener('input', show);
        input.addEventListener('keydown', event => { if (event.key === 'Escape') hide(); });
        choices().forEach(choice => choice.addEventListener('click', () => {
            input.value = choice.dataset.nameOption;
            input.focus();
            hide();
        }));
        combobox.querySelectorAll('[data-delete-name]').forEach(button => button.addEventListener('click', async event => {
            event.preventDefault();
            event.stopPropagation();
            const name = button.dataset.deleteName;
            if (!combobox.dataset.deleteEndpoint || !window.confirm(`Delete ${name} from the OR staff list?`)) return;
            const csrf = document.querySelector('[name="csrf_token_form"]')?.value || '';
            const body = new URLSearchParams({csrf_token_form: csrf, name});
            try {
                const response = await fetch(combobox.dataset.deleteEndpoint, {
                    method: 'POST',
                    headers: {'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'},
                    body: body.toString(),
                });
                if (!response.ok) throw new Error();
            } catch {
                window.alert('The name could not be deleted.');
                return;
            }
            const category = combobox.dataset.nameCombobox;
            document.querySelectorAll(`[data-name-combobox="${category}"] [data-delete-name]`).forEach(deleteButton => {
                if (deleteButton.dataset.deleteName === name) deleteButton.closest('.name-option-row')?.remove();
            });
            show();
        }));
        document.addEventListener('click', event => { if (!combobox.contains(event.target)) hide(); });
    });

    const picker = document.querySelector('[data-procedure-picker]');
    const search = document.querySelector('[data-procedure-search]');
    const results = document.querySelector('[data-procedure-results]');
    const title = document.querySelector('[data-picker-title]');
    const close = document.querySelector('[data-picker-close]');
    const rateFields = [...document.querySelectorAll('[data-case-rate]')];
    if (!picker || !search || !results || !title || !close || rateFields.length !== 2) return;
    const fields = Object.fromEntries(['procedure_name', 'first_case_rate', 'second_case_rate'].map(name => [name, document.querySelector(`[name="${name}"]`)]));
    const baseProcedure = fields.procedure_name.value.trim();
    const selections = {first: null, second: null};
    let active = 'first';
    let timer;
    const clear = () => { results.replaceChildren(); results.hidden = true; };
    const choose = procedure => {
        selections[active] = procedure;
        fields[`${active}_case_rate`].value = procedure.rvs_code;
        const firstDescription = selections.first?.description || baseProcedure;
        fields.procedure_name.value = [firstDescription, selections.second?.description].filter(Boolean).join('; ');
        picker.hidden = true;
        clear();
    };
    const fetchProcedures = async query => {
        if (query.length < 2) return [];
        const response = await fetch(`${search.dataset.endpoint}?q=${encodeURIComponent(query)}`, {headers: {'Accept': 'application/json'}});
        if (!response.ok) throw new Error();
        return response.json();
    };
    const render = procedures => {
        clear();
        for (const procedure of procedures) {
            const option = document.createElement('button');
            option.type = 'button';
            option.className = 'procedure-result';
            option.textContent = `${procedure.rvs_code} — ${procedure.description}`;
            option.addEventListener('click', () => choose(procedure));
            results.appendChild(option);
        }
        results.hidden = procedures.length === 0;
    };
    const searchNow = async () => {
        try { render(await fetchProcedures(search.value.trim())); } catch { clear(); }
    };
    rateFields.forEach(field => field.addEventListener('click', () => {
        active = field.dataset.caseRate;
        title.textContent = active === 'first' ? 'Select first case-rate procedure' : 'Select second case-rate procedure';
        picker.hidden = false;
        search.value = selections[active]?.rvs_code || '';
        clear();
        search.focus();
        search.select();
    }));
    search.addEventListener('input', () => {
        clearTimeout(timer);
        if (search.value.trim().length < 2) { clear(); return; }
        timer = setTimeout(searchNow, 200);
    });
    search.addEventListener('keydown', async event => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        try {
            const procedures = await fetchProcedures(search.value.trim());
            const exact = procedures.find(procedure => procedure.rvs_code.toLowerCase() === search.value.trim().toLowerCase());
            if (exact) choose(exact); else render(procedures);
        } catch { clear(); }
    });
    close.addEventListener('click', () => { picker.hidden = true; clear(); });
    picker.addEventListener('click', event => { if (event.target === picker) { picker.hidden = true; clear(); } });
})();

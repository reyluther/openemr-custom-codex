(() => {
    const search = document.querySelector('[data-procedure-search]');
    const results = document.querySelector('[data-procedure-results]');
    if (!search || !results) return;
    const fields = Object.fromEntries(['procedure_name', 'rvs_code', 'first_case_rate', 'second_case_rate'].map(name => [name, document.querySelector(`[name="${name}"]`)]));
    let timer;
    const clear = () => { results.replaceChildren(); results.hidden = true; };
    search.addEventListener('input', () => {
        clearTimeout(timer);
        const query = search.value.trim();
        if (query.length < 2) { clear(); return; }
        timer = setTimeout(async () => {
            try {
                const response = await fetch(`${search.dataset.endpoint}?q=${encodeURIComponent(query)}`, {headers: {'Accept': 'application/json'}});
                if (!response.ok) throw new Error();
                const procedures = await response.json();
                clear();
                for (const procedure of procedures) {
                    const option = document.createElement('button');
                    option.type = 'button';
                    option.className = 'procedure-result';
                    option.textContent = `${procedure.rvs_code} — ${procedure.description} — ₱${procedure.case_rate}`;
                    option.addEventListener('click', () => {
                        fields.procedure_name.value = procedure.description;
                        fields.rvs_code.value = procedure.rvs_code;
                        fields.first_case_rate.value = procedure.case_rate;
                        fields.second_case_rate.value = procedure.case_rate;
                        search.value = procedure.description;
                        clear();
                    });
                    results.appendChild(option);
                }
                results.hidden = procedures.length === 0;
            } catch { clear(); }
        }, 200);
    });
    document.addEventListener('click', event => { if (!results.contains(event.target) && event.target !== search) clear(); });
})();

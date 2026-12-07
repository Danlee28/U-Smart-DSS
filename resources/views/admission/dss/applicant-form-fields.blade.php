@if($app->profile_photo)<img src="/applicants/{{ $app->id }}/profile-photo" alt="Your profile photo" width="96" height="96" style="object-fit:cover;border-radius:50%">@endif
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('.wizard-form-container form');
    const courseSection = [...document.querySelectorAll('.admission-form-group')].find(section => section.querySelector('h3')?.textContent.trim() === 'Course preferences');
    if (!form || !courseSection) return;
    const catalog = @json($programs->map(fn($program) => ['id' => $program->id, 'name' => $program->name, 'code' => $program->code])->values());
    const selected = @json($app->programPreferences->pluck('program_id')->values());
    const fallback = @json([$app->program, $app->program_second_choice]);
    const chosen = [selected[0] ?? catalog.find(p => p.name === fallback[0])?.id, selected[1] ?? catalog.find(p => p.name === fallback[1])?.id, selected[2] ?? null];
    courseSection.innerHTML = '<h3>Course preferences</h3><p class="muted">Select three different active programs in preference order.</p>';
    ['First choice program','Second choice program','Third choice program'].forEach((label, index) => {
        const field = document.createElement('div');
        const title = document.createElement('label'); title.textContent = label; title.htmlFor = `program-choice-${index + 1}`;
        const select = document.createElement('select'); select.name = `program_choice_${index + 1}`; select.id = title.htmlFor;
        select.add(new Option('Select a program', ''));
        catalog.forEach(program => select.add(new Option(`${program.name}${program.code ? ` (${program.code})` : ''}`, program.id)));
        if (chosen[index]) select.value = chosen[index];
        field.append(title, select); courseSection.append(field);
    });
    form.addEventListener('submit', event => {
        const activeStep = document.querySelector('.admission-substep.active')?.dataset.formStep;
        if (activeStep !== '2') return;
        const choices = [...form.querySelectorAll('[name^="program_choice_"]')];
        const values = choices.map(choice => choice.value);
        const invalid = values.some(value => !value) || new Set(values).size !== 3;
        if (invalid) {
            event.preventDefault();
            alert('Select three different active programs before continuing.');
        }
    });
});
</script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const country = document.getElementById('address-country');
    const region = document.getElementById('address-region');
    if (!country || !region) return;

    const fieldLabel = id => document.querySelector(`label[for="${id}"]`);
    const provinceLabel = fieldLabel('address-province');
    const cityLabel = fieldLabel('address-city');
    const barangayLabel = fieldLabel('address-barangay');
    const postalLabel = fieldLabel('address-postal');
    const streetLabel = fieldLabel('address-street');
    const addressNote = document.querySelector('.address-block>p.muted');
    const province = document.getElementById('address-province');
    const city = document.getElementById('address-city');
    const barangay = document.getElementById('address-barangay');
    const postal = document.getElementById('address-postal');
    const street = document.getElementById('address-street');

    const updateAddressHints = () => {
        const countryName = country.value.trim();
        const isPhilippines = countryName.toLowerCase() === 'philippines';
        const isOtherCountry = countryName !== '' && !isPhilippines;
        if (isPhilippines) {
            if (region.value === 'Outside the Philippines') region.value = '';
            region.hidden = false;
            if (region.previousElementSibling?.tagName === 'LABEL') region.previousElementSibling.hidden = false;
            provinceLabel.textContent = 'Province'; province.placeholder = 'Province';
            cityLabel.textContent = 'City / municipality'; city.placeholder = 'City or municipality';
            barangayLabel.textContent = 'Barangay'; barangay.placeholder = 'Barangay';
            postalLabel.textContent = 'Postal code'; postal.placeholder = 'Postal code';
            streetLabel.textContent = 'House / unit, street, sitio or purok'; street.placeholder = 'House number, street, subdivision, sitio or purok';
            if (addressNote) addressNote.textContent = 'Choose your Philippine region, then enter your province, city or municipality, barangay, and street address.';
        } else if (isOtherCountry) {
            region.value = 'Outside the Philippines';
            region.hidden = true;
            if (region.previousElementSibling?.tagName === 'LABEL') region.previousElementSibling.hidden = true;
            provinceLabel.textContent = 'State / province / region'; province.placeholder = 'For example: California or Ontario';
            cityLabel.textContent = 'City / town'; city.placeholder = 'City or town';
            barangayLabel.textContent = 'District / neighborhood (if applicable)'; barangay.placeholder = 'District or neighborhood';
            postalLabel.textContent = 'ZIP / postal code'; postal.placeholder = 'ZIP or postal code';
            streetLabel.textContent = 'House / unit and street address'; street.placeholder = 'House number, street, apartment or unit';
            if (addressNote) addressNote.textContent = `Enter the address format used in ${countryName}. Examples are shown in each field.`;
        } else {
            region.hidden = false;
            if (region.previousElementSibling?.tagName === 'LABEL') region.previousElementSibling.hidden = false;
            provinceLabel.textContent = 'State / province / region'; province.placeholder = 'State, province or region';
            cityLabel.textContent = 'City / town'; city.placeholder = 'City or town';
            barangayLabel.textContent = 'District / neighborhood (if applicable)'; barangay.placeholder = 'District or neighborhood';
            postalLabel.textContent = 'ZIP / postal code'; postal.placeholder = 'ZIP or postal code';
            streetLabel.textContent = 'House / unit and street address'; street.placeholder = 'House number, street, apartment or unit';
            if (addressNote) addressNote.textContent = 'Choose a country first; address fields will show matching labels and examples.';
        }
    };

    country.addEventListener('input', updateAddressHints);
    country.addEventListener('change', updateAddressHints);
    updateAddressHints();
});
</script>

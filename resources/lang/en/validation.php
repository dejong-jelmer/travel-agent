<?php

return [
    'custom' => [
        // Newsletter
        'name.max' => 'The entered name is too long.',
        'email.unique' => 'There is already a newsletter subscription with this email address.',
        'email.required' => 'Please enter an email address.',
        'email.email' => 'This does not appear to be a valid email address.',

        // Booking
        // Date & confirmation
        'departure_date.required' => 'Please select a departure date.',
        'departure_date.date' => 'The selected date is invalid.',
        'departure_date.after' => 'The departure date cannot be in the past.',
        'departure_date.blocked' => 'The selected departure date is not available for this trip.',
        'date_range_end' => 'The end date must be on or after the start date.',
        'has_confirmed.accepted' => 'You must still agree.',
        'has_accepted_conditions.accepted' => 'You must still agree to the terms and conditions.',

        // Contact details
        'contact.street.required' => 'Please enter a street name.',
        'contact.house_number.required' => 'Please enter a house number.',
        'contact.house_number.regex' => 'Please enter a valid house number.',
        'contact.postal_code.required' => 'Please enter a postal code.',
        'contact.postal_code.regex' => 'Please enter a valid postal code for the Netherlands or Belgium.',
        'contact.city.required' => 'Please enter a city name.',
        'contact.email.required' => 'Please enter an email address.',
        'contact.email.email' => 'Please enter a valid email address.',
        'contact.phone.required' => 'Please enter a phone number.',
        'contact.phone.phone' => 'Please enter a valid Dutch or Belgian phone number.',

        // Travelers adults
        'travelers.*.*.first_name.required' => 'A first name must be entered for this traveler.',
        'travelers.*.*.last_name.required' => 'A last name must be entered for this traveler.',
        'travelers.*.*.birthdate.required' => 'A date of birth must be entered for this traveler.',
        'travelers.*.*.birthdate.date_format' => 'A valid date of birth must be entered for this traveler.',
        'travelers.*.*.nationality.required' => 'A nationality must be entered for this traveler.',
        'travelers.adults.*.birthdate.before' => 'Adults must be at least 12 years or older.',
        'travelers.adults.*.birthdate.after' => 'The date of birth must not be more than 100 years ago.',
        'travelers.children.*.birthdate.after_or_equal' => 'For children, a maximum age of 12 years applies, children aged 12 and over count as adults.',
        'travelers.children.*.birthdate.before' => 'The date of birth cannot be in the future.',
        'travelers.children.*.birthdate' => 'Invalid date of birth.',
        'travelers.*.*.special_requests.max' => 'Special requests may not exceed 1000 characters.',
        'travelers.*.*.special_requests_consent.required_with' => 'You must give consent to process the special requests you entered.',
        'travelers.*.*.special_requests_consent.accepted' => 'You must give consent to process the special requests you entered.',
        'special_requests_consent_required' => 'You must give consent to process the special requests you entered.',

        // Trip
        'highlights.*.title.required_with' => 'Please enter a title for this highlight.',
        'highlights.*.title.distinct' => 'This title is already used by another highlight.',
        'highlights.*.category.enum' => 'Choose a valid category for this highlight.',
        'highlights.*.category.required_with' => 'Choose a category for this own label.',
        'highlights.*.label.max' => 'An own label can contain at most :max characters.',
        'key_facts.max' => 'You can enter at most :max points.',
        'key_facts.*.label.required' => 'Enter a label for this point.',
        'key_facts.*.label.max' => 'A label can contain at most :max characters.',
        'key_facts.*.value.required' => 'Enter a value for this point.',
        'key_facts.*.value.max' => 'A value can contain at most :max characters.',
        'key_facts.*.icon.required' => 'Choose an icon for this point.',
        'key_facts.*.icon.enum' => 'Choose a valid icon for this point.',
        'journey_section.in' => 'Choose a section from the description, or choose "None".',
        'section_images.*.integer' => 'Choose a photo from the gallery of this trip, or choose "No photo".',
        'section_images.*.in' => 'Choose a photo from the gallery of this trip, or choose "No photo".',
        'faqs.*.question.required' => 'Enter a question, or remove this row.',
        'faqs.*.question.max' => 'A question can contain at most :max characters.',
        'faqs.*.answer.required' => 'Enter an answer to this question.',
        'faqs.*.answer.max' => 'An answer can contain at most :max characters.',
        'faqs.*.id.exists' => 'This question does not belong to this trip. Reload the page.',
        'fit_points.fits.required_if_accepted' => 'Add at least one point that suits the traveller, or switch the block off.',
        'fit_points.*.*.text.required' => 'Enter a point, or remove this row.',
        'fit_points.*.*.text.max' => 'A point can contain at most :max characters.',
        // After the rules of the rows: * also matches the dots of fit_points.fits.0.text
        'fit_points.*.max' => 'A list can contain at most :max points.',

        // Main booker
        'main_booker' => [
            'too_young' => 'The main booker must be at least 18 years old.',
        ],
        'prices' => [
            'overlap' => 'Price periods may not overlap each other.',
        ],
        'itinerary' => [
            'days' => [
                'overlap' => 'These travel day(s) overlap with an existing itinerary item.',
            ],
        ],
        'departure_date' => [
            'blocked' => 'It is not possible to start this trip on the chosen departure date.',
        ],
    ],
];

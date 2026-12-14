<?php

/*
 | The public website's editable content. Each section below becomes one editor
 | page in the admin. To make something new editable, add it here, in
 | database/content/default-site.json and in the Angular defaults.
 */

$text = fn (string $label, array $extra = []) => ['type' => 'text', 'label' => $label] + $extra;
$area = fn (string $label, array $extra = []) => ['type' => 'textarea', 'label' => $label] + $extra;
$req = fn (string $label, array $extra = []) => ['type' => 'text', 'label' => $label, 'required' => true] + $extra;
$toggle = fn (string $label) => ['type' => 'toggle', 'label' => $label];
$strings = fn (string $label) => ['type' => 'strings', 'label' => $label, 'help' => 'One per line.'];
$icon = ['type' => 'icon', 'label' => 'Icon'];
$image = fn (string $label, string $help = 'PNG, JPG or WebP, up to 3 MB.') => ['type' => 'image', 'label' => $label, 'help' => $help];
$link = fn (string $label) => ['type' => 'link', 'label' => $label, 'help' => 'A page on this site such as /contact, or a full https:// address.'];
$group = fn (string $label, array $fields) => ['type' => 'group', 'label' => $label, 'fields' => $fields];
$list = fn (string $label, string $item, string $title, array $fields) => ['type' => 'list', 'label' => $label, 'item' => $item, 'title' => $title, 'fields' => $fields];
$select = fn (string $label, array $options) => ['type' => 'select', 'label' => $label, 'options' => $options];

$visuals = $select('Illustration', ['dashboard' => 'Dashboard', 'mobile' => 'Mobile', 'design' => 'Design', 'cloud' => 'Cloud', 'network' => 'Network']);
$heading = fn (string $label) => $group($label, ['title' => $req('Heading'), 'description' => $text('Supporting line')]);
$cta = $group('Call to action at the bottom', [
    'title' => $req('Heading'), 'description' => $text('Supporting line'),
    'primaryLabel' => $req('Main button'), 'secondaryLabel' => $req('Second button'),
]);
$section = fn (string $title, array $fields, bool $visible = true) => $group($title, ($visible ? ['visible' => $toggle('Show this section')] : []) + $fields);
$cards = fn (string $label, string $item) => ['items' => $list($label, $item, 'title', ['icon' => $icon, 'title' => $req('Title'), 'description' => $area('Description')])];
$navLink = ['label' => $req('Label'), 'path' => ['type' => 'link', 'label' => 'Goes to', 'required' => true]];

return [
    // Where the public website is served, for "View website" links.
    'url' => env('SITE_URL', 'http://localhost:4200'),

    'upload_dir' => public_path('uploads'),

    'groups' => [
        'Whole website' => ['brand', 'appearance', 'navigation', 'contact_info', 'whatsapp', 'footer', 'seo'],
        'Home page' => ['home', 'clients', 'why_us', 'process_steps', 'stats', 'testimonials'],
        'Products, services and work' => ['products', 'products_page', 'services', 'services_page', 'projects', 'projects_page', 'project_detail'],
        'About page' => ['about', 'team', 'milestones', 'core_values', 'approach'],
        'Careers and ideas' => ['careers', 'ideas'],
        'Other pages' => ['contact_page', 'not_found'],
    ],

    'sections' => [
        'brand' => ['label' => 'Company and logo', 'help' => 'Name, logo and short description.', 'fields' => [
            'name' => $req('Company name'), 'legalName' => $req('Legal name (footer)'), 'tagline' => $text('Tagline'),
            'description' => $area('Footer description'), 'logo' => $image('Logo', 'Square works best. PNG, JPG or WebP, up to 3 MB.'),
        ]],
        'appearance' => ['label' => 'Accent colour', 'help' => 'The blue used for buttons and highlights.', 'fields' => [
            'accentColor' => ['type' => 'color', 'label' => 'Accent colour', 'help' => 'Format #1b51ef. Leave empty to keep the original design.'],
        ]],
        'navigation' => ['label' => 'Menu', 'help' => 'Top menu links and buttons.', 'fields' => [
            'items' => $list('Menu links', 'link', 'label', $navLink),
            'ctaLabel' => $req('Top-right button text'), 'mobileCtaLabel' => $req('Phone menu button text'),
        ]],
        'contact_info' => ['label' => 'Contact details and social media', 'help' => 'Shown on the Contact page and footer.', 'fields' => [
            'email' => ['type' => 'email', 'label' => 'Email', 'required' => true], 'phone' => $text('Phone'),
            'location' => $text('Address'), 'hours' => $text('Working hours'),
            'socials' => $list('Social media', 'account', 'label', [
                'label' => $req('Name'),
                'brand' => $select('Icon', ['github' => 'GitHub', 'linkedin' => 'LinkedIn', 'x' => 'X', 'instagram' => 'Instagram', 'whatsapp' => 'WhatsApp']),
                'url' => ['type' => 'link', 'label' => 'Profile address', 'required' => true],
            ]),
        ]],
        'whatsapp' => ['label' => 'WhatsApp button', 'help' => 'The floating chat button.', 'fields' => [
            'enabled' => $toggle('Show the button'),
            'number' => $text('WhatsApp number', ['help' => 'With country code, for example 2557XXXXXXXX. While empty, the button opens the Contact page.', 'pattern' => '/^(\+?[0-9 ]{10,18})?$/']),
            'message' => $text('Opening message'), 'label' => $req('Button text'),
        ]],
        'footer' => ['label' => 'Footer', 'help' => 'Link columns and closing lines.', 'fields' => [
            'columns' => $list('Link columns', 'column', 'title', ['title' => $req('Column title'), 'links' => $list('Links', 'link', 'label', $navLink)]),
            'servicesTitle' => $req('Services column title'), 'contactTitle' => $req('Contact column title'),
            'rights' => $text('Copyright wording'), 'note' => $text('Closing line'),
        ]],
        'seo' => ['label' => 'Search engines and tab titles', 'help' => 'Browser titles and the search description.', 'fields' => [
            'home' => $req('Home title'), 'about' => $req('About title'), 'services' => $req('Services title'),
            'products' => $req('Products title'), 'projects' => $req('Projects title'), 'contact' => $req('Contact title'),
            'description' => $area('Search engine description'),
        ]],

        'home' => ['label' => 'Home page headings', 'help' => 'Top banner, section headings, and which sections show.', 'fields' => [
            'hero' => $group('Top banner', [
                'titleStart' => $req('Heading, first part'), 'titleHighlight' => $text('Heading, coloured part'), 'subtitle' => $area('Text under the heading'),
                'primaryLabel' => $req('Main button'), 'primaryLink' => $link('Main button goes to'),
                'secondaryLabel' => $req('Second button'), 'secondaryLink' => $link('Second button goes to'),
            ]),
            'intro' => $section('Introduction', [
                'title' => $req('Heading'), 'description' => $text('Supporting line'), 'body' => $area('Paragraph'), 'linkLabel' => $req('Link text'),
                'highlights' => $list('Highlights', 'highlight', 'title', ['icon' => $icon, 'title' => $req('Title'), 'text' => $area('Text')]),
            ]),
            'services' => $section('Services preview', ['title' => $req('Heading'), 'description' => $text('Supporting line'), 'linkLabel' => $req('Link text')]),
            'why' => $section('Why choose us', ['title' => $req('Heading'), 'description' => $text('Supporting line'), 'buttonLabel' => $req('Button text')]),
            'featured' => $section('Featured projects', ['title' => $req('Heading'), 'description' => $text('Supporting line'), 'linkLabel' => $req('Link text')]),
            'process' => $section('Process', ['title' => $req('Heading'), 'description' => $text('Supporting line')]),
            'stats' => $section('Numbers', []),
            'testimonials' => $section('Testimonials', ['title' => $req('Heading'), 'description' => $text('Supporting line')]),
            'cta' => $section('Call to action', ['title' => $req('Heading'), 'description' => $text('Supporting line'), 'primaryLabel' => $req('Main button'), 'secondaryLabel' => $req('Second button')]),
        ]],
        'clients' => ['label' => 'Client names', 'help' => 'Names under the top banner. Empty hides the row.', 'fields' => ['items' => $strings('Client names')]],
        'why_us' => ['label' => 'Reasons to choose us', 'help' => 'The "Why us" list.', 'fields' => $cards('Reasons', 'reason')],
        'process_steps' => ['label' => 'Process steps', 'help' => 'Steps of how you work.', 'fields' => ['items' => $list('Steps', 'step', 'title', [
            'step' => $req('Number, e.g. 01'), 'icon' => $icon, 'title' => $req('Title'), 'description' => $area('Description'),
        ])]],
        'stats' => ['label' => 'Numbers', 'help' => 'The animated figures. Use real ones.', 'fields' => ['items' => $list('Figures', 'figure', 'label', [
            'value' => ['type' => 'number', 'label' => 'Number', 'required' => true], 'suffix' => $text('After the number (+, %)'),
            'label' => $req('Label'), 'hint' => $text('Small print'),
        ])]],
        'testimonials' => ['label' => 'Testimonials', 'help' => 'Client quotes. Publish only real ones, with permission.', 'fields' => ['items' => $list('Testimonials', 'testimonial', 'author', [
            'author' => $req('Person'), 'role' => $text('Job title'), 'company' => $text('Company'), 'initials' => $text('Initials'),
            'rating' => ['type' => 'number', 'label' => 'Stars (1 to 5)', 'min' => 1, 'max' => 5], 'photo' => $image('Photo (optional)'), 'quote' => $area('Quote', ['required' => true]),
        ])]],

        'products' => ['label' => 'Products', 'help' => 'Add, edit, order or hide your products.', 'fields' => ['items' => $list('Products', 'product', 'name', [
            'name' => $req('Name'), 'slug' => ['type' => 'slug', 'label' => 'Short ID', 'from' => 'name'], 'published' => $toggle('Published on the website'),
            'summary' => $area('Short description', ['help' => 'Empty shows the "coming soon" text.']), 'features' => $strings('Features'),
            'url' => $link('Product website (optional)'), 'image' => $image('Picture (optional)'),
        ])]],
        'products_page' => ['label' => 'Products page headings', 'help' => 'Wording around the product list.', 'fields' => [
            'hero' => $heading('Top of the page'), 'comingSoon' => $req('Text for products without a description'), 'cta' => $cta,
        ]],
        'services' => ['label' => 'Services', 'help' => 'Your services, also listed in the footer and contact form.', 'fields' => ['items' => $list('Services', 'service', 'title', [
            'title' => $req('Name'), 'slug' => ['type' => 'slug', 'label' => 'Short ID', 'from' => 'title'], 'icon' => $icon, 'visual' => $visuals,
            'summary' => $area('Short description'), 'description' => $area('Full description'),
            'benefits' => $strings('Benefits'), 'technologies' => $strings('Technologies'), 'deliverables' => $strings('Deliverables'),
        ])]],
        'services_page' => ['label' => 'Services page headings', 'help' => 'Wording around the services.', 'fields' => [
            'hero' => $heading('Top of the page'), 'discussLabel' => $req('Button on each service'), 'relatedLabel' => $req('Link on each service'), 'cta' => $cta,
        ]],
        'projects' => ['label' => 'Projects and case studies', 'help' => 'Your portfolio. "Featured" ones appear on the home page (first three).', 'fields' => ['items' => $list('Projects', 'project', 'title', [
            'title' => $req('Name'), 'slug' => ['type' => 'slug', 'label' => 'Web address ID', 'from' => 'title'], 'client' => $text('Client'),
            'category' => $req('Category', ['help' => 'The filter buttons are built from these, e.g. Web, Mobile.']),
            'year' => ['type' => 'number', 'label' => 'Year', 'required' => true, 'min' => 1990, 'max' => 2100], 'featured' => $toggle('Featured on the home page'),
            'summary' => $area('One-line summary'), 'challenge' => $area('Challenge'), 'solution' => $area('Solution'),
            'outcomes' => $list('Outcomes', 'outcome', 'label', ['value' => $req('Figure'), 'label' => $req('What it measures')]),
            'technologies' => $strings('Technologies'), 'services' => $strings('Services provided'),
            'image' => $image('Cover picture (optional)', 'Empty keeps the drawn illustration.'), 'visual' => $visuals,
            'accent' => $select('Illustration colour', ['brand' => 'Blue', 'iris' => 'Light blue']),
        ])]],
        'projects_page' => ['label' => 'Projects page headings', 'help' => 'Wording around the portfolio.', 'fields' => ['hero' => $heading('Top of the page'), 'cta' => $cta]],
        'project_detail' => ['label' => 'Case study page wording', 'help' => 'Headings used on every case study.', 'fields' => [
            'challengeTitle' => $req('Challenge heading'), 'solutionTitle' => $req('Solution heading'), 'outcomesTitle' => $req('Outcomes heading'),
            'technologyTitle' => $req('Technology heading'), 'servicesTitle' => $req('Services heading'), 'buttonLabel' => $req('Button text'),
            'moreTitle' => $req('Related projects heading'), 'cta' => $cta,
        ]],

        'about' => ['label' => 'About page wording', 'help' => 'Introduction, mission, vision and headings.', 'fields' => [
            'hero' => $heading('Top of the page'),
            'overview' => $group('Company overview', [
                'title' => $req('Heading'), 'description' => $text('Supporting line'), 'body' => $area('Paragraph'),
                'facts' => $list('Key facts', 'fact', 'label', ['label' => $req('Label'), 'value' => $req('Value')]),
            ]),
            'mission' => $group('Mission', ['title' => $area('Statement', ['required' => true]), 'body' => $area('Explanation')]),
            'vision' => $group('Vision', ['title' => $area('Statement', ['required' => true]), 'body' => $area('Explanation')]),
            'timelineTitle' => $req('History heading'), 'values' => $heading('Values heading'),
            'approach' => $heading('Approach heading'), 'team' => $heading('Team heading'), 'cta' => $cta,
        ]],
        'team' => ['label' => 'Team', 'help' => 'People shown on the About page. Separate from staff accounts.', 'fields' => ['items' => $list('Team members', 'person', 'name', [
            'name' => $req('Name'), 'role' => $text('Job title'), 'initials' => $text('Initials'), 'photo' => $image('Photo (optional)'),
            'bio' => $area('Short biography'), 'expertise' => $strings('Skills'),
        ])]],
        'milestones' => ['label' => 'Company history', 'help' => 'The timeline.', 'fields' => ['items' => $list('Milestones', 'milestone', 'title', [
            'year' => $req('Year'), 'title' => $req('Title'), 'description' => $area('Description'),
        ])]],
        'core_values' => ['label' => 'Core values', 'help' => 'What the company stands for.', 'fields' => $cards('Values', 'value')],
        'approach' => ['label' => 'Approach', 'help' => 'How you work with technology.', 'fields' => ['items' => $list('Principles', 'principle', 'title', ['title' => $req('Title'), 'description' => $area('Description')])]],

        'careers' => ['label' => 'Careers page', 'help' => 'Switch the careers and volunteering page on or off, and edit its wording.', 'fields' => [
            'enabled' => $toggle('Show the careers page and application form'),
            'heroTitle' => $req('Heading'), 'heroDescription' => $area('Text under the heading'),
            'formTitle' => $req('Form heading'), 'formNote' => $text('Note under the form heading'),
            'consent' => $req('Consent sentence'), 'successTitle' => $req('Thank-you heading'), 'successText' => $text('Thank-you text'),
        ]],
        'ideas' => ['label' => 'Idea submission page', 'help' => 'Switch the "Share an idea" page on or off, and edit its wording.', 'fields' => [
            'enabled' => $toggle('Show the idea submission page and form'),
            'heroTitle' => $req('Heading'), 'heroDescription' => $area('Text under the heading'),
            'formTitle' => $req('Form heading'), 'formNote' => $text('Note under the form heading'),
            'consent' => $req('Consent sentence'), 'successTitle' => $req('Thank-you heading'), 'successText' => $text('Thank-you text'),
        ]],

        'contact_page' => ['label' => 'Contact page wording', 'help' => 'Form headings and messages.', 'fields' => [
            'title' => $req('Heading'), 'subtitle' => $text('Supporting line'), 'formTitle' => $req('Form heading'), 'formNote' => $text('Form note'),
            'messagePlaceholder' => $text('Hint inside the message box'), 'consent' => $req('Consent sentence'), 'buttonLabel' => $req('Send button'),
            'footnote' => $text('Note beside the button'), 'successTitle' => $req('Thank-you heading'), 'successText' => $text('Thank-you text'),
        ]],
        'not_found' => ['label' => '"Page not found"', 'help' => 'Shown for wrong addresses.', 'fields' => ['title' => $req('Heading'), 'description' => $text('Text')]],
    ],

    // Names the website knows how to draw (src/app/core/icons.ts).
    'icons' => ['arrowRight', 'award', 'boxes', 'briefcase', 'calendar', 'check', 'circleCheck', 'clock', 'cloud', 'code', 'compass', 'cpu',
        'database', 'eye', 'flask', 'gauge', 'gitBranch', 'globe', 'heart', 'home', 'info', 'layers', 'lightbulb', 'mail', 'mapPin', 'message',
        'monitor', 'network', 'palette', 'phone', 'rocket', 'search', 'send', 'settings', 'shield', 'smartphone', 'handshake', 'star', 'target',
        'terminal', 'trendingUp', 'users', 'workflow', 'wrench', 'zap'],
];

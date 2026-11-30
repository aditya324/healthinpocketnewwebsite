<?php

namespace App\Support;

class StorePages
{
    /**
     * The store's written pages. The policy pages are also given to the chatbot,
     * so both show the same wording.
     *
     * Lines starting with "## " are headings and lines starting with "- " are bullets.
     *
     * @return array<string, array{title: string, body: list<string>}>
     */
    public static function all(): array
    {
        return [
            'about' => [
                'title' => 'About Us',
                'body' => [
                    'Sunrise Digital is a marketplace for agency-grade digital services. Businesses buy websites, branding, marketing, and SEO as clear offers with a price, a scope, and a delivery time.',
                    'The catalog is run by Sunrise. Each service is sold and delivered through this store, with GST added on the price and an invoice for every placed order.',
                ],
            ],
            'careers' => [
                'title' => 'Careers',
                'body' => [
                    'Sunrise Digital hires people who can ship client work: design, development, marketing, and project delivery.',
                    'There are no open roles listed on this page yet. Write to the address in the footer when a role is a fit, and include the work you want to do.',
                ],
            ],
            'press' => [
                'title' => 'Press',
                'body' => [
                    'Sunrise Digital is a store for packaged digital services. For a press question, use the email in the footer and include the publication and the deadline.',
                    'Product facts live on this site: the services, the packages, and the prices shown at checkout.',
                ],
            ],
            'privacy' => [
                'title' => 'Privacy Policy',
                'body' => [
                    'At Sunrisedigital.co.in, accessible from sunrisedigital.co.in, one of our main priorities is the privacy of our visitors. This Privacy Policy document contains types of information that is collected and recorded by Sunrisedigital.co.in and how we use it.',
                    'If you have additional questions or require more information about our Privacy Policy, do not hesitate to contact us.',
                    'This Privacy Policy applies only to our online activities and is valid for visitors to our website with regards to the information that they shared and/or collect in Sunrisedigital.co.in. This policy is not applicable to any information collected offline or via channels other than this website. Our Privacy Policy was created with the help of the Free Privacy Policy Generator.',
                    '## Consent',
                    'By using our website, you hereby consent to our Privacy Policy and agree to its terms.',
                    '## Information we collect',
                    'The personal information that you are asked to provide, and the reasons why you are asked to provide it, will be made clear to you at the point we ask you to provide your personal information.',
                    'If you contact us directly, we may receive additional information about you such as your name, email address, phone number, the contents of the message and/or attachments you may send us, and any other information you may choose to provide.',
                    'When you register for an Account, we may ask for your contact information, including items such as name, company name, address, email address, and telephone number.',
                    '## How we use your information',
                    'We use the information we collect in various ways, including to:',
                    '- Provide, operate, and maintain our website',
                    '- Improve, personalize, and expand our website',
                    '- Understand and analyze how you use our website',
                    '- Develop new products, services, features, and functionality',
                    '- Communicate with you, either directly or through one of our partners, including for customer service, to provide you with updates and other information relating to the website, and for marketing and promotional purposes',
                    '- Send you emails',
                    '- Find and prevent fraud',
                    '## Log Files',
                    "Sunrisedigital.co.in follows a standard procedure of using log files. These files log visitors when they visit websites. All hosting companies do this and a part of hosting services' analytics. The information collected by log files include internet protocol (IP) addresses, browser type, Internet Service Provider (ISP), date and time stamp, referring/exit pages, and possibly the number of clicks. These are not linked to any information that is personally identifiable. The purpose of the information is for analyzing trends, administering the site, tracking users' movement on the website, and gathering demographic information.",
                    '## Cookies and Web Beacons',
                    "Like any other website, Sunrisedigital.co.in uses 'cookies'. These cookies are used to store information including visitors' preferences, and the pages on the website that the visitor accessed or visited. The information is used to optimize the users' experience by customizing our web page content based on visitors' browser type and/or other information.",
                    '## Google DoubleClick DART Cookie',
                    'Google is one of a third-party vendor on our site. It also uses cookies, known as DART cookies, to serve ads to our site visitors based upon their visit to sunrisedigital.co.in and other sites on the internet. However, visitors may choose to decline the use of DART cookies by visiting the Google ad and content network Privacy Policy at the following URL – https://policies.google.com/technologies/ads',
                    '## Advertising Partners Privacy Policies',
                    'You may consult this list to find the Privacy Policy for each of the advertising partners of Sunrisedigital.co.in.',
                    "Third-party ad servers or ad networks uses technologies like cookies, JavaScript, or Web Beacons that are used in their respective advertisements and links that appear on Sunrisedigital.co.in, which are sent directly to users' browser. They automatically receive your IP address when this occurs. These technologies are used to measure the effectiveness of their advertising campaigns and/or to personalize the advertising content that you see on websites that you visit.",
                    'Note that Sunrisedigital.co.in has no access to or control over these cookies that are used by third-party advertisers.',
                    '## Third Party Privacy Policies',
                    "Sunrisedigital.co.in's Privacy Policy does not apply to other advertisers or websites. Thus, we are advising you to consult the respective Privacy Policies of these third-party ad servers for more detailed information. It may include their practices and instructions about how to opt-out of certain options.",
                    "You can choose to disable cookies through your individual browser options. To know more detailed information about cookie management with specific web browsers, it can be found at the browsers' respective websites.",
                    '## CCPA Privacy Rights (Do Not Sell My Personal Information)',
                    'Under the CCPA, among other rights, California consumers have the right to:',
                    "- Request that a business that collects a consumer's personal data disclose the categories and specific pieces of personal data that a business has collected about consumers.",
                    '- Request that a business delete any personal data about the consumer that a business has collected.',
                    "- Request that a business that sells a consumer's personal data, not sell the consumer's personal data.",
                    'If you make a request, we have one month to respond to you. If you would like to exercise any of these rights, please contact us.',
                    '## GDPR Data Protection Rights',
                    'We would like to make sure you are fully aware of all of your data protection rights. Every user is entitled to the following:',
                    '- The right to access – You have the right to request copies of your personal data. We may charge you a small fee for this service.',
                    '- The right to rectification – You have the right to request that we correct any information you believe is inaccurate. You also have the right to request that we complete the information you believe is incomplete.',
                    '- The right to erasure – You have the right to request that we erase your personal data, under certain conditions.',
                    '- The right to restrict processing – You have the right to request that we restrict the processing of your personal data, under certain conditions.',
                    '- The right to object to processing – You have the right to object to our processing of your personal data, under certain conditions.',
                    '- The right to data portability – You have the right to request that we transfer the data that we have collected to another organization, or directly to you, under certain conditions.',
                    'If you make a request, we have one month to respond to you. If you would like to exercise any of these rights, please contact us.',
                    "## Children's Information",
                    'Another part of our priority is adding protection for children while using the internet. We encourage parents and guardians to observe, participate in, and/or monitor and guide their online activity.',
                    'Sunrisedigital.co.in does not knowingly collect any Personal Identifiable Information from children under the age of 13. If you think that your child provided this kind of information on our website, we strongly encourage you to contact us immediately and we will do our best efforts to promptly remove such information from our records.',
                ],
            ],
            'terms' => [
                'title' => 'Terms of Service',
                'body' => [
                    "Welcome to Sunrise Digital Media's Terms and Conditions. By using our website and services, you agree to abide by the following terms and conditions.",
                    '## Acceptance of Terms',
                    "Users agree to these terms upon accessing or using Sunrise Digital Media's website or services.",
                    '## User Conduct',
                    '- Users are prohibited from engaging in any unlawful or prohibited activities.',
                    '- Users must respect intellectual property rights and refrain from unauthorized use of content.',
                    '## Privacy Policy Link',
                    'For information on how we collect, use, and protect your data, please refer to our Privacy Policy on this website.',
                    '## Intellectual Property Rights',
                    "All content, trademarks, and intellectual property displayed on Sunrise Digital Media's website belong to Sunrise Digital Media and may not be used without permission.",
                    '## Liability Limitations',
                    'Sunrise Digital Media is not liable for any direct, indirect, or consequential damages arising from the use of our website or services.',
                    '## Governing Law',
                    'These terms and conditions are governed by the laws of India/Karnataka, and any disputes will be resolved in accordance with these laws.',
                    '## Changes to Terms',
                    'Sunrise Digital Media reserves the right to modify or update these terms and conditions. Users will be notified of changes through our website.',
                    '## Contact Information',
                    'For inquiries regarding our Terms and Conditions, please contact us at contact.sunrisedesign@gmail.com',
                    '## What these terms cover',
                    "These terms apply when you use the Sunrise Digital Media website or services. Using the site means you accept them. You may not use the site for anything unlawful, and you may not reuse the studio's content, trademarks, or creative without permission. How personal data is handled is described in the privacy policy, which is linked above.",
                    'The terms are governed by the laws of India and Karnataka. Sunrise Digital Media can update them, and changes are posted on this website. Questions about the terms go to contact.sunrisedesign@gmail.com. This summary is only a guide. The sections above are the terms themselves.',
                    'If you are a client under a separate proposal or invoice, that document and these website terms both matter. The proposal describes the campaign. These terms describe use of the website and the baseline rules for services. Ask if you are unsure which one answers your question, and write to contact.sunrisedesign@gmail.com rather than guessing.',
                ],
            ],
            'refund' => [
                'title' => 'Refund Policy',
                'body' => [
                    "Welcome to Sunrise Digital Media's Refund Policy. This policy outlines the terms and conditions under which refunds are provided for our products and services.",
                    '## Eligibility',
                    'Customers who have purchased products or services directly from Sunrise Digital Media are eligible for refunds.',
                    '## Conditions for Refunds',
                    '- Refunds are available within 30 days of the purchase date.',
                    '- Refunds are applicable for defective products or services, or if the customer is dissatisfied with the quality.',
                    '- Customized or personalized services may not be eligible for refunds.',
                    '## Refund Process',
                    'To request a refund, please contact our support team at contact.sunrisedesign@gmail.com with your order details and reason for the refund request.',
                    '## Refund Timeframe',
                    'Refunds will be processed within 7 business days after the request is approved.',
                    '## Exceptions',
                    '- Digital downloads and services that have been provided as agreed upon may not be eligible for refunds.',
                    '- Additional conditions may apply to specific products or services, which will be communicated at the time of purchase.',
                    '## Contact Information',
                    'If you have any questions about our Refund Policy, please contact us at support@sunrisedigitalmedia.com.',
                    '## Changes to Terms',
                    'Sunrise Digital Media reserves the right to modify or update these terms and conditions. Users will be notified of changes through our website.',
                    '## Contact Information',
                    'For inquiries regarding our Terms and Conditions, please contact us at contact.sunrisedesign@gmail.com',
                    '## How a refund request is handled',
                    'Refunds apply to products and services bought directly from Sunrise Digital Media, on the conditions listed above. To ask for one, email contact.sunrisedesign@gmail.com with the order details and the reason. Approved refunds are processed within 7 business days. Questions about the policy can also go to that inbox. This note does not add new exceptions. The sections above are the policy.',
                    'Include the invoice number, the date of payment, and the service name in the refund email. A request with those three details is faster to match than a note that only says the charge was unexpected. The 7 business day clock starts after the request is approved, not from the moment the email is sent.',
                ],
            ],
        ];
    }

    /**
     * @return array{title: string, body: list<string>}|null
     */
    public static function find(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }
}

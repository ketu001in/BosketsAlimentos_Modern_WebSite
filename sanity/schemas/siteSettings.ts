import { defineType, defineField } from 'sanity'

export default defineType({
  name: 'siteSettings',
  title: 'Site Settings',
  type: 'document',
  __experimental_actions: ['update', 'publish'],
  fields: [
    defineField({ name: 'siteName',    title: 'Site Name',    type: 'string' }),
    defineField({ name: 'tagline',     title: 'Tagline',      type: 'string' }),
    defineField({ name: 'contactEmail',title: 'Contact Email',type: 'string' }),
    defineField({ name: 'aboutHero',   title: 'About Us — Hero subtitle', type: 'string' }),
    defineField({ name: 'socialInstagram', title: 'Instagram URL', type: 'url' }),
    defineField({ name: 'socialYoutube',   title: 'YouTube URL',   type: 'url' }),
    defineField({ name: 'primaryColor',    title: 'Primary Color (hex)', type: 'string',
      description: 'e.g. #1f6e43 — overrides the default brand green' }),
    defineField({ name: 'accentColor',     title: 'Accent Color (hex)',  type: 'string',
      description: 'e.g. #e26a1f — overrides the default orange' }),
  ],
  preview: { select: { title: 'siteName' } },
})

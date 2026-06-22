import { defineType, defineField } from 'sanity'

export default defineType({
  name: 'page',
  title: 'Pages',
  type: 'document',
  fields: [
    defineField({ name: 'title',       title: 'Page Title', type: 'string', validation: r => r.required() }),
    defineField({ name: 'slug',        title: 'URL Slug',   type: 'slug', options: { source: 'title' }, validation: r => r.required() }),
    defineField({ name: 'body',        title: 'Content',    type: 'array', of: [{ type: 'block' }, { type: 'image', options: { hotspot: true } }] }),
    defineField({ name: 'metaDesc',    title: 'Meta Description', type: 'text', rows: 2 }),
    defineField({ name: 'published',   title: 'Published',  type: 'boolean', initialValue: false }),
    defineField({ name: 'visibility',  title: 'Visibility', type: 'string',
      options: { list: [{ title: 'Public', value: 'public' }, { title: 'Members only', value: 'members' }] },
      initialValue: 'public' }),
  ],
  preview: { select: { title: 'title', subtitle: 'slug.current' } },
})

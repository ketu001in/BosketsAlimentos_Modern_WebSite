import { defineConfig } from 'sanity'
import { structureTool } from 'sanity/structure'
import { visionTool } from '@sanity/vision'
import { schemaTypes } from './schemas'

export default defineConfig({
  name:      'bosketsalimentos',
  title:     "Bosket's Alimentos CMS",
  projectId: 'REPLACE_WITH_PROJECT_ID',   // from sanity.io/manage
  dataset:   'production',
  plugins: [
    structureTool({
      structure: (S) =>
        S.list().title('Content').items([
          S.listItem().title('Site Settings').id('siteSettings')
            .child(S.document().schemaType('siteSettings').documentId('siteSettings')),
          S.divider(),
          S.documentTypeListItem('page').title('Pages'),
          S.documentTypeListItem('menuItem').title('Menu Items'),
          S.divider(),
          S.documentTypeListItem('galleryImage').title('Gallery'),
          S.documentTypeListItem('announcement').title('Announcements'),
        ]),
    }),
    visionTool(),
  ],
  schema: { types: schemaTypes },
})

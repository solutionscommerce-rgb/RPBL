import { defineConfig } from 'sanity'
import { structureTool } from 'sanity/structure'
import { visionTool } from '@sanity/vision'
import { schemaTypes } from './schemaTypes'

const projectId = process.env.SANITY_STUDIO_PROJECT_ID || 'YOUR_SANITY_PROJECT_ID'
const dataset = process.env.SANITY_STUDIO_DATASET || 'production'

export default defineConfig({
  name: 'rp-beyond-limits',
  title: 'RP Beyond Limits CMS',
  projectId,
  dataset,
  plugins: [
    structureTool({
      structure: (S) =>
        S.list()
          .title('RP Beyond Limits Backend')
          .items([
            S.documentTypeListItem('specialistCentre').title('RP & IRD Specialist Centres'),
            S.documentTypeListItem('treatmentOption').title('Today: Treatment Cards'),
            S.documentTypeListItem('curatedTrial').title('Top 10: Curated Trials'),
            S.documentTypeListItem('treatmentUpdate').title('Treatments & Trial Updates'),
            S.documentTypeListItem('learningLesson').title('Learning Centre Lessons'),
            S.documentTypeListItem('topPick').title('Top Picks Products'),
            S.divider(),
            S.documentTypeListItem('userAccount').title('Users & Roles'),
            S.documentTypeListItem('supportTicket').title('Support Tickets'),
          ]),
    }),
    visionTool(),
  ],
  schema: {
    types: schemaTypes,
  },
})

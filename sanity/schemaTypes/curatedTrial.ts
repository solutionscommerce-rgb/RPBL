import { defineType, defineField } from 'sanity'

export const curatedTrial = defineType({
  name: 'curatedTrial', title: 'Top 10: Curated Clinical Trial', type: 'document',
  initialValue: { published: false },
  description: 'Client-selected trials. Verify every field against the linked NCT record before publishing.',
  fields: [
    defineField({ name: 'name', title: 'Trial / Therapy name', type: 'string', validation: r => r.required() }),
    defineField({ name: 'position', title: 'Display position (1–10)', type: 'number', validation: r => r.required().integer().min(1).max(10) }),
    defineField({ name: 'phase', title: 'Verified phase', type: 'string', validation: r => r.required() }),
    defineField({ name: 'gene', title: 'Specific gene, or Gene-agnostic', type: 'string', validation: r => r.required() }),
    defineField({ name: 'visionStage', title: 'Who it is for: stage of vision loss', type: 'string', validation: r => r.required() }),
    defineField({ name: 'ageRange', title: 'Who it is for: age range', type: 'string', validation: r => r.required() }),
    defineField({ name: 'recruitmentStatus', title: 'Recruitment status', type: 'string', options: { list: ['Recruiting', 'Not yet recruiting', 'Active', 'Completed'] }, validation: r => r.required() }),
    defineField({ name: 'nctId', title: 'NCT number (links to ClinicalTrials.gov)', type: 'string', validation: r => r.required().regex(/^NCT\d{8}$/, { name: 'NCT number' }) }),
    defineField({ name: 'lastVerified', title: 'Last verified date', type: 'date', validation: r => r.required().custom(v => !v || v <= new Date().toISOString().slice(0,10) || 'Verification date cannot be in the future.') }),
    defineField({ name: 'published', title: 'Show in curated list', type: 'boolean', initialValue: false }),
  ],
  orderings: [{ title: 'Client display order', name: 'position', by: [{ field: 'position', direction: 'asc' }] }],
  preview: { select: { title: 'name', subtitle: 'nctId' } },
})

# 0001. One Laravel app with Inertia and Svelte, no API

- Status: Accepted
- Story: ITERA-01 (project setup)

## Context

Itera is a web app for one user or a small team. It has many forms (areas, projects, tasks, sprints, the review) and a few pages with live interaction (the board, the priority stack). One developer builds it.

A separate frontend with a JSON API needs two projects, an API contract, token or cookie authentication across them, and validation in two places.

## Decision

Build one Laravel 13 app. Inertia 3 sends each page to a Svelte 5 component as props. Wayfinder generates TypeScript functions for the Laravel routes and form actions.

- Laravel does the routing, the validation, the authorization, and the sessions (Fortify).
- Svelte renders the pages and handles the interaction in the browser.
- The frontend never writes a URL by hand. It imports the route from `@/routes` or `@/actions`.

## Consequences

- One deploy, one session, one place for validation. Laravel returns the form errors, and Inertia shows them next to the fields.
- Feature tests can test a full request, including the page props (`assertInertia`).
- A renamed route breaks the TypeScript build, not the running app.
- A mobile app or a public API in the future needs new API routes. The actions and queries stay usable for that.

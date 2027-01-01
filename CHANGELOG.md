# Changelog

## 0.3.4 (2027-01-01)
- Topic pages show the one-sentence summary written in the post's own One-sentence summary field. Until now they read only the passage viewer's box, which was last filled from the summaries sheet; that one still shows where the post's own field is empty.

## 0.3.3 (2026-12-31)
- New shortcode [topic_list] for the home page: the six top categories as rows, each with its color down the left edge, its name and post count, and a link to its page under the Topics page. It never makes its page the Topics page.
- The Topics page can no longer be the site's front page or posts page, even if [topic_browser] is put there by mistake, so topic addresses always stay under the Topic Browser page. The plugin now looks for the Topics page again only when a page with [topic_browser] is saved or the front page setting changes, not on every page save.

## 0.3.2 (2026-12-31)
- Each top category's box now lists all its groups (or its topics, where it has no groups) with their post counts, each a link: a group opens its category at that group, a topic opens its own page. The category's name and count at the top of the box open the category.
- Each top category has a quiet color of its own: a thin band across the top of its box, carried to its category and topic pages as a short band above the heading, the top edge of each group or topic box, and the lines under each list of posts.

## 0.3.1 (2026-12-31)
- The page title lines up with the topics below it: on the Topics page only, a small script in the page's head moves the theme's title area in to the content's edge (measured in the browser, so it holds at any width), and keeps the theme's notch under the title.
- Less space around the title, the same as the passage viewer: 26 px above and 20 px below the title (16 and 14 on a phone), and 24 px of gray above the card (12 on a phone). More room between the title area and "Find a topic".
- Removed the line "6 categories. Choose one to see its topics."

## 0.3.0 (2026-12-31)
- The Topics page becomes three views, as in the "boxes within boxes" preview Paul picked: the six top categories as boxes; a category with its groups as boxes in columns holding a box for each topic; and a topic alone on the page with its posts by category in columns, Opposites set apart, and links to the other topics in its group.
- Each category and topic has its own address under the Topics page (/topics/doctrine/faith/), written out by the server with its own title and canonical address, and listed in Jetpack's sitemap and in WordPress's own sitemap. Unknown addresses get a proper "Page not found". With plain permalinks, the views use ?bomt_cat= and ?bomt_topic= instead.
- The rewrite rules rebuild by themselves after a deploy, a rename or move of the Topics page, or an outline change that adds or renames a top category. Old addresses from before a rename lead to the new ones.
- Topics over 100 posts show the newest 30 of each long list, with "Show all" (a link that also works without scripts).
- Find a topic is on every view and goes straight to the topic. With scripts on, views change without a page reload, and Back works.
- Descriptions stay hidden until written in the outline; a written one becomes the view's search description. Subtopics are unchanged and still off.
- Removed the 0.2 expandable list, the bars and the heading REST route.

## 0.2.2 (2026-12-30)
- The search box is now "Find a topic": as you type, it lists top categories, groups and headings whose names match, or that hold a matching category (opposites included). Choosing one scrolls to it and opens a heading. It runs in the page, with no server call.
- Removed the post-title search and its REST route.

## 0.2.1 (2026-12-30)
- Outline: the Nature of God group is now God, and its Being of God heading is now Nature of God. Names moves from Jesus Christ to a new heading, Divine nature and identity, with Divine Nature, in Plan of Salvation. Women leaves the outline until there is a people page.
- Title search now finds every published post, including posts in no topic; those show without topic links.
- Tools > Topic browser warns when a saved outline hides a changed outline that came with a new version.

## 0.2.0 (2026-12-30)
- New Topics page built on the blog's categories, in the format of the December 30 review page: six top categories, groups and headings with post counts and bars; a heading opens to its posts by category, newest first, with summaries where there are; Opposites set apart in Attributes of Christ; title search that jumps to a post's topics.
- The outline ships with the plugin and can be edited under Tools > Topic browser, with optional descriptions at every level and subtopics that can take posts from other categories (Delegation under Leadership is written in, turned off).
- The page is written out with its counts, so it shows at once; a heading's posts load when opened. Counts are cached until a post, category or the outline changes.
- Retired the 0.1.0 lesson-based browser, its Topic groups and its setup screen. Nothing saved on the site was deleted; Tools > Topic browser lists what is left over.

## 0.1.0 (2026-12-14)
- First version: Topic groups taxonomy (Doctrines with the 28 Religion 275 lessons; Practical), setup screen that creates the groups and places 1,259 posts from the December 2026 preview, and the [topic_browser] shortcode with search, lesson tiles, main-insight cards and posts in scripture order.

# v2.0.1
## 2026-12-17

1. [](#improved)
    * The last successfully fetched copy of every legal text is kept in the site's data folder (`user/data/janolaw/`). If janolaw.de cannot be reached or does not deliver a document, this copy is shown instead of an error notice, a warning is written to the Grav log, and the plugin tries again after five minutes. Unlike the cache, the copy survives clearing the cache; it is stored per user id, shop id, document and language, so after changing the ids no text of the previous shop shows up.
    * Author now reads "Jan Giebels i.A. janolaw GmbH".

# v2.0.0
## 2026-10-19

1. [](#bugfix)
    * Requests to janolaw.de now use a 5 second timeout and one retry instead of the 60 second socket default, use one GET per document instead of a HEAD + GET pair, and a failed fetch no longer crashes with "Trying to access array offset on false" - this hung and then broke any page (and the simplesearch results page, which renders every page's content) when janolaw.de dropped a connection, which it does occasionally within a quick series of requests.
    * A failed fetch is cached for 5 minutes instead of until the next cache clear, so an outage no longer leaves the error notice on the legal page.

# v1.0.1
## 27-01-2025

1. [](#improved)
    * styling documentation
  
2. [](#bugfix)
    * fix for english documents

# v1.0.0
## 16-01-2025

1. [](#new)
    * janolaw AGB-Hosting first release, get more informations at [janolaw GmbH](https://janolaw.de)

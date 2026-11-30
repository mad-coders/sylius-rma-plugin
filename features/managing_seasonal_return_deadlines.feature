@madcoders_rma @managing_seasonal_return_deadlines
Feature: Managing seasonal return deadlines
    In order to run a holiday return policy without changing the deadline of every order
    As an Administrator
    I want to give orders placed in a season a longer return window on selected reasons

    Background:
        Given the store operates on a single channel in "United States"
        And there are return reasons:
            | code      | name      | deadline_to_return |
            | reason_14 | Reason 14 | 14                 |
            | reason_30 | Reason 30 | 30                 |
        And I am logged in as an administrator

    @ui
    Scenario: Adding a seasonal rule with a number of days
        Given I want to create a new seasonal return deadline
        When I specify its code as "black_friday"
        And I name it "Black Friday"
        And I make it apply to orders placed from "2026-11-20" to "2026-11-30"
        And I give it 60 days to return
        And I make it available in channel "United States"
        And I make it apply to the return reason "Reason 14"
        And I add it
        Then I should be notified that it has been successfully created
        And the seasonal return deadline "Black Friday" should appear in the list

    @ui
    Scenario: Adding a seasonal rule with a fixed return date
        Given I want to create a new seasonal return deadline
        When I specify its code as "christmas"
        And I name it "Christmas"
        And I make it apply to orders placed from "2026-12-01" to "2026-12-24"
        And I allow returns until "2027-01-31"
        And I make it available in channel "United States"
        And I make it apply to the return reason "Reason 14"
        And I make it apply to the return reason "Reason 30"
        And I add it
        Then I should be notified that it has been successfully created
        And the seasonal return deadline "Christmas" should appear in the list

    @ui
    Scenario: A rule needs at least one channel and one reason
        Given I want to create a new seasonal return deadline
        When I specify its code as "christmas"
        And I name it "Christmas"
        And I make it apply to orders placed from "2026-12-01" to "2026-12-24"
        And I give it 60 days to return
        And I try to add it
        Then I should see the seasonal return deadline validation message "Please choose at least one channel"
        And I should see the seasonal return deadline validation message "Please choose at least one return reason"
        And there should be no seasonal return deadline with code "christmas"

    @ui
    Scenario: The number of days must be between 1 and 365
        Given I want to create a new seasonal return deadline
        When I specify its code as "christmas"
        And I name it "Christmas"
        And I make it apply to orders placed from "2026-12-01" to "2026-12-24"
        And I give it 366 days to return
        And I make it available in channel "United States"
        And I make it apply to the return reason "Reason 14"
        And I try to add it
        Then I should see the seasonal return deadline validation message "Please enter a whole number of days between 1 and 365"
        And there should be no seasonal return deadline with code "christmas"

    @ui
    Scenario: The placement window cannot end before it starts
        Given I want to create a new seasonal return deadline
        When I specify its code as "christmas"
        And I name it "Christmas"
        And I make it apply to orders placed from "2026-12-24" to "2026-12-01"
        And I give it 60 days to return
        And I make it available in channel "United States"
        And I make it apply to the return reason "Reason 14"
        And I try to add it
        Then I should see the seasonal return deadline validation message "The last placement date cannot be before the first one"
        And there should be no seasonal return deadline with code "christmas"

    @ui
    Scenario: The return date cannot be before the end of the placement window
        Given I want to create a new seasonal return deadline
        When I specify its code as "christmas"
        And I name it "Christmas"
        And I make it apply to orders placed from "2026-12-01" to "2026-12-24"
        And I allow returns until "2026-12-20"
        And I make it available in channel "United States"
        And I make it apply to the return reason "Reason 14"
        And I try to add it
        Then I should see the seasonal return deadline validation message "The return until date cannot be before the last placement date"
        And there should be no seasonal return deadline with code "christmas"

    @ui
    Scenario: The code must be unique
        Given there is a seasonal return deadline "Christmas" for orders placed between 40 and 20 days ago giving the return reason "reason_14" 60 days
        And I want to create a new seasonal return deadline
        When I specify its code as "christmas"
        And I name it "Another Christmas"
        And I make it apply to orders placed from "2026-12-01" to "2026-12-24"
        And I give it 60 days to return
        And I make it available in channel "United States"
        And I make it apply to the return reason "Reason 14"
        And I try to add it
        Then I should see the seasonal return deadline validation message "This code is already used by another seasonal return deadline"

    @ui
    Scenario: Changing the number of days of a rule
        Given there is a seasonal return deadline "Christmas" for orders placed between 40 and 20 days ago giving the return reason "reason_14" 60 days
        And I want to modify the seasonal return deadline "Christmas"
        When I change its days to return to 90
        And I save my changes
        Then I should be notified that it has been successfully edited
        And the seasonal return deadline "Christmas" should give "90" days to return
        And I should not be able to edit its code

    @ui
    Scenario: Deleting a rule
        Given there is a seasonal return deadline "Christmas" for orders placed between 40 and 20 days ago giving the return reason "reason_14" 60 days
        When I delete the seasonal return deadline "Christmas"
        Then I should be notified that it has been successfully deleted
        And the seasonal return deadline "Christmas" should no longer exist
